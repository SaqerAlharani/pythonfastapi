import cv2
import numpy as np
import base64
from fastapi import HTTPException

def decode_base64_image(base64_string: str):
    """
    Decodes a base64 string to an OpenCV image (BGR format).
    Expects strings like 'data:image/jpeg;base64,...' or raw base64.
    """
    try:
        if "," in base64_string:
            base64_string = base64_string.split(",")[1]
        
        img_data = base64.b64decode(base64_string)
        nparr = np.frombuffer(img_data, np.uint8)
        img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
        
        if img is None:
            raise ValueError("Decoded image is None")
            
        return img
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Invalid image data: {str(e)}")

def normalize_pixels(img):
    """
    Example normalization logic if needed.
    """
    return cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
