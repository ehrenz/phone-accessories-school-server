from flask import blueprints, request, jsonify
from werkzeug.security import generate_password_hash, check_password_hash
import uuid
import pymysql
import datetime
import jwt

from config import get_db_connection, JWT_SECRET


#initialize blueprint for auth routes
auth_bp = blueprints.Blueprint('auth_bp', __name__)


#A. User Registration Route
@auth_bp.route('/register', methods=['POST'])
def register():

    #1. Get the JSON data from the request
    data = request.get_json()

    email = data.get('email')
    password = data.get('password')
    full_name = data.get('full_name')
    phone = data.get('phone', None)

    if not email or not password:
        return jsonify({'status': 'error', 'message': 'Email and password are required'}), 400
    
    connection = get_db_connection()
    try:
        with connection.cursor() as cursor:
            
            # 2.Check if email already exists
            check_email_sql = "SELECT user_id FROM users WHERE email = %s"
            cursor.execute(check_email_sql, (email,))
            existing_user = cursor.fetchone()
            if existing_user:
                return jsonify({'status': 'error', 'message': 'Email already registered'}), 400
            
            # 3. Insert new user into the database
            user_id = str(uuid.uuid4())     # Generate a unique user ID
            hashed_password = generate_password_hash(password)  # Hash the password
            role = 'customer'  # Default role
            status = 'active'  

            # 4. Insert the new user into the database
            insert_user_sql = """
                INSERT INTO users (user_id, email, password_hash, full_name, phone, role, status)
                VALUES (%s, %s, %s, %s, %s, %s, %s)
            """
            cursor.execute(insert_user_sql, (user_id, email, hashed_password, full_name, phone, role, status))

        # 5. Commit the transaction to save the new user
        connection.commit()

        return jsonify({'status': 'success', 'message': 'User registered successfully'}), 201
    
    except Exception as e:

        # if there's an error, rollback the transaction and return an error response
        connection.rollback()
        return jsonify({'status': 'error', 'message': 'Error registering user', 'error': str(e)}), 500
    
    finally:
        # ensure the database connection is closed after the operation
        connection.close()

#B. User Login Route
@auth_bp.route('/login', methods=['POST'])

def login():
    data = request.get_json()
    email = data.get('email')
    password = data.get('password')

    #Chekck if email and password are provided
    if not email or not password:
        return jsonify({'status': 'error', 'message': 'Email and password are required'}), 400
    
    connection = get_db_connection()
    try:
        with connection.cursor() as cursor:
            #1. Fetch the user by email
            fetch_user_sql = "SELECT user_id, email, password_hash, role FROM users WHERE email = %s"
            cursor.execute(fetch_user_sql, (email,))
            user = cursor.fetchone()    

            #2. If user not found or password does not match, return error
            if not user or not check_password_hash(user['password_hash'], password):
                return jsonify({'status': 'error', 'message': 'Invalid email or password'}), 401
            
            #3. If authentication is successful, update last_login timestamp
            update_login_sql = "UPDATE users SET last_login = NOW() WHERE user_id = %s"
            cursor.execute(update_login_sql, (user['user_id'],))

            #commit the transaction to save the last login time
            connection.commit()

            #4. Generate JWT token with user_id and role
            # Set token to expire in 24 hours
            
            token_payload = {
                'user_id': user['user_id'],
                'email': user['email'],
                'role': user['role'],
                'exp': datetime.datetime.utcnow() + datetime.timedelta(days=1)
            }

            token = jwt.encode(token_payload, JWT_SECRET, algorithm='HS256')

            #5. Return the token in the response to the client
            return jsonify({
                "message": "Login successful",
                "access_token": token,
                "user": {
                    "user_id": user['user_id'],
                    "email": user['email'],
                    "role": user['role']
                }
            }), 200
        
    except Exception as e:
        connection.rollback()
        return jsonify({'status': 'error', 'message': 'Error during login', 'error': str(e)}), 500
    
    finally:
        connection.close()




            
