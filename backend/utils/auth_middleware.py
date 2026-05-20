import jwt
from flask import request, jsonify, g
from functools import wraps

from config import JWT_SECRET

def require_auth(f):
    @wraps(f)
    def decorated(*args, **kwargs):
        token = None

        #1. Get the token from the Authorization header
        if 'Authorization' in request.headers:
            auth_header = request.headers['Authorization']

            # Expecting header format: "Bearer <token>"
            if auth_header.startswith('Bearer '):
                token = auth_header.split(' ')[1]

        #2. If no token is provided, return an error
        if not token:
            return jsonify({
                "status": "error",
                "message": "You are not authorized to access this resource. Please login to obtain an access token."
            }), 401
        
        try:
            #3. Decode the token to get user information
            decoded_token = jwt.decode(token, JWT_SECRET, algorithms=['HS256'])
            g.user = decoded_token # Store user info in Flask's global context for access in route functions
        except jwt.ExpiredSignatureError:
            return jsonify({
                "status": "error",
                "message": "Token has expired. Please login again to obtain a new access token."
            }), 401
        except jwt.InvalidTokenError:
            return jsonify({
                "status": "error",
                "message": "Invalid token or token is faked. Please login again to obtain a valid access token."
            }), 401

        #if everything is fine, then we can proceed to the actual route function
        return f(*args, **kwargs)
    return decorated
