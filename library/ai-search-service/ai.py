import os
import numpy as np
from flask import Flask, request, jsonify
from tensorflow.keras.applications.resnet50 import ResNet50, preprocess_input
from tensorflow.keras.preprocessing import image
from tensorflow.keras.models import Model
from sklearn.metrics.pairwise import cosine_similarity

app = Flask(__name__)

base_model = ResNet50(weights='imagenet', include_top=False, pooling='avg')

product_vectors = {} 

def extract_features(img_path):
    try:
        img = image.load_img(img_path, target_size=(224, 224))
        x = image.img_to_array(img)
        x = np.expand_dims(x, axis=0)
        x = preprocess_input(x)
        features = base_model.predict(x)
        return features.flatten()
    except:
        return None

# Call this once when starting the script to "learn" your current products
def learn_products():
    print("AI is scanning inventory...")
    folder_path = '../../image/product' 
    for filename in os.listdir(folder_path):
        if filename.endswith(".jpg") or filename.endswith(".png"):

            pid = filename.split('.')[0] 
            path = os.path.join(folder_path, filename)
            product_vectors[pid] = extract_features(path)
    print(f"Learned {len(product_vectors)} products.")

@app.route('/scan', methods=['POST'])
def scan():
    if 'file' not in request.files:
        return jsonify({'error': 'No file'}), 400
    
    file = request.files['file']
    temp_path = "temp_search.jpg"
    file.save(temp_path)

    query_vec = extract_features(temp_path)
    
    scores = {}
    print("\n--- ANALYZING NEW IMAGE ---")
    
    for pid, p_vec in product_vectors.items():
        if p_vec is not None:
            sim = cosine_similarity([query_vec], [p_vec])[0][0]
            scores[pid] = float(sim)
            
            if sim > 0.05:
                print(f"   Product ID: {pid} | Score: {sim:.4f}")

    # Sort results
    ranked = sorted(scores.items(), key=lambda x: x[1], reverse=True)

    top_results = [pid for pid, score in ranked[:5] if score > 0.05]

    print(f" >> Sending back IDs: {top_results}")
    
    # Return as string for PHP
    return jsonify({'status': 'success', 'ids': ",".join(top_results)})

if __name__ == '__main__':
    learn_products() # Build database on launch
    app.run(port=5000)