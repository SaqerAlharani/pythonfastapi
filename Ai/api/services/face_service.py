import face_recognition
import numpy as np
import json
from typing import List, Optional

class FaceService:
    @staticmethod
    def get_face_encoding(rgb_image) -> Optional[np.ndarray]:
        """
        Extracts the first face encoding found in the image.
        """
        encodings = face_recognition.face_encodings(rgb_image)
        if len(encodings) > 0:
            return encodings[0]
        return None

    @staticmethod
    def get_average_encoding(rgb_images: List[np.ndarray]) -> Optional[np.ndarray]:
        """
        Calculates an average encoding from multiple images for better accuracy.
        """
        encodings = []
        for img in rgb_images:
            enc = FaceService.get_face_encoding(img)
            if enc is not None:
                encodings.append(enc)
        
        if not encodings:
            return None
            
        return np.mean(encodings, axis=0)

    @staticmethod
    def compare_faces(reference_encoding: np.ndarray, current_encoding: np.ndarray, tolerance: float = 0.5) -> dict:
        """
        Compares a current face encoding against a reference encoding.
        """
        results = face_recognition.compare_faces([reference_encoding], current_encoding, tolerance=tolerance)
        distance = face_recognition.face_distance([reference_encoding], current_encoding)[0]
        
        return {
            "match": bool(results[0]),
            "confidence": float(1 - distance),
            "distance": float(distance)
        }

    @staticmethod
    def detect_liveness(image) -> bool:
        """
        Simplified liveness detection placeholder.
        In a real app, this would use EAR (Eye Aspect Ratio) or 
        a deep learning model to detect spoofing.
        """
        # Placeholder: Basic check if image is not too static or too 'flat'
        # For now, we return True, but this is where the liveness logic goes.
        return True
