from fastapi import FastAPI, HTTPException, Request
from pydantic import BaseModel
import uvicorn
import json
import numpy as np

# Import our custom modules
from utils.image_utils import decode_base64_image, normalize_pixels
from services.face_service import FaceService

app = FastAPI(title="AI Face Authentication API")

class EnrollRequest(BaseModel):
    images: list[str]  # List of base64 strings

class VerifyRequest(BaseModel):
    image: str         # Single base64 string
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
    Verify a single frame against a reference embedding.
    Includes a liveness check placeholder.
    """
    try:
        # 1. Decode current frame
        bgr_img = decode_base64_image(req.image)
        rgb_img = normalize_pixels(bgr_img)
        
        # 2. Extract current face encoding
        current_encoding = FaceService.get_face_encoding(rgb_img)
        if current_encoding is None:
            return {"status": "denied", "reason": "no_face", "message": "لم يتم اكتشاف وجه"}

        # 3. Liveness Detection
        is_live = FaceService.detect_liveness(bgr_img)
        if not is_live:
            return {"status": "denied", "reason": "spoofing", "message": "فشل التحقق من الحيوية (صورة غير حقيقية)"}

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
                "message": "تم التحقق بنجاح"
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
