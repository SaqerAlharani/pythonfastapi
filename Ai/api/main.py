from fastapi import FastAPI, HTTPException, Request
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import uvicorn
import json
import numpy as np

# Import our custom modules
from utils.image_utils import decode_base64_image, normalize_pixels
from services.face_service import FaceService

app = FastAPI(title="AI Face Authentication API")

# Configure CORS to allow requests from your PHP site
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"], # يسمح لجميع المواقع بالوصول، يمكنك تحديد رابط موقعك هنا للأمان
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

class EnrollRequest(BaseModel):
    images: list[str]  # List of base64 strings

class VerifyRequest(BaseModel):
    images: list[str]  # List of base64 strings (Sequence of frames)
    reference_embedding: str  # JSON string of the stored embedding

@app.get("/")
async def root():
    return {"status": "online", "message": "AI Face Authentication API is running"}

@app.post("/enroll")
async def enroll(req: EnrollRequest):
    """
    Process multiple images and return an average embedding for enrollment.
    """
    if not req.images:
        raise HTTPException(status_code=400, detail="No images provided")

    rgb_images = []
    for img_b64 in req.images:
        try:
            bgr_img = decode_base64_image(img_b64)
            rgb_img = normalize_pixels(bgr_img)
            rgb_images.append(rgb_img)
        except Exception:
            continue

    if not rgb_images:
        raise HTTPException(status_code=400, detail="Could not decode any images")

    avg_encoding = FaceService.get_average_encoding(rgb_images)
    
    if avg_encoding is None:
        raise HTTPException(status_code=400, detail="No faces detected in the provided images")

    return {
        "status": "success",
        "embedding": json.dumps(avg_encoding.tolist())
    }

@app.post("/verify")
async def verify(req: VerifyRequest):
    """
    Verify identity + Liveness (Blink Detection) using a sequence of frames.
    """
    try:
        if not req.images:
             return {"status": "denied", "reason": "no_images", "message": "لم يتم استلام أي صور"}

        # 1. Decode all frames
        rgb_frames = []
        for img_64 in req.images:
            try:
                bgr = decode_base64_image(img_64)
                rgb = normalize_pixels(bgr)
                rgb_frames.append(rgb)
            except:
                continue
        
        if not rgb_frames:
             return {"status": "denied", "reason": "bad_images", "message": "فشل في معالجة الصور"}

        # 2. Check Liveness (Blink)
        liveness_result = FaceService.detect_blink(rgb_frames)
        if not liveness_result["verified"]:
            return {
                "status": "denied", 
                "reason": liveness_result["reason"], 
                "message": liveness_result["message"]
            }

        # 3. Check Identity (Match against the first valid face found)
        # We can pick the middle frame or iterate until we find a face
        current_encoding = None
        for frame in rgb_frames:
            current_encoding = FaceService.get_face_encoding(frame)
            if current_encoding is not None:
                break
        
        if current_encoding is None:
            return {"status": "denied", "reason": "no_face", "message": "لم يتم اكتشاف وجه في الصور"}

        # 4. Compare with reference
        try:
            ref_encoding = np.array(json.loads(req.reference_embedding))
        except Exception:
            raise HTTPException(status_code=400, detail="Invalid reference embedding format")

        result = FaceService.compare_faces(ref_encoding, current_encoding)

        if result["match"]:
            return {
                "status": "approved",
                "confidence": result["confidence"],
                "message": "تم التحقق من الهوية والحيوية بنجاح"
            }
        else:
            return {
                "status": "denied", 
                "reason": "mismatch", 
                "confidence": result["confidence"],
                "message": "الوجه غير متطابق"
            }

    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

if __name__ == "__main__":
    uvicorn.run(app, host="0.0.0.0", port=8000)
