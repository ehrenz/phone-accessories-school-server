from flask import blueprints, request, jsonify, g
from config import get_db_connection
from utils.auth_middleware import require_auth

#initialize blueprint for user routes
user_bp = blueprints.Blueprint('user_bp', __name__)

# 1. View User Profile Route (Read - GET)
@user_bp.route('/profile', methods=['GET'])
@require_auth # This route requires authentication

def get_profile():
    #get user info from the global context set by the auth middleware
    current_user = g.user
    user_id = current_user['user_id']  # Assuming the token contains user_id

    connection = get_db_connection()
    try:
        with connection.cursor() as cursor:
            # Fetch user profile information from the database
            fetch_profile_sql = """
                SELECT email, full_name, phone, role, status, created_at
                FROM users
                WHERE user_id = %s
            """
            cursor.execute(fetch_profile_sql, (user_id,))
            user_profile = cursor.fetchone()

        if not user_profile:
            return jsonify({'status': 'error', 'message': 'User not found'}), 404

        return jsonify({
            'status': 'success',
            'data': user_profile
        }), 200
    
    except Exception as e:
        return jsonify({'status': 'error', 'message': f'An error occurred: {str(e)}'}), 500
    finally:
        connection.close()
        

#2. Update User Profile Route (Update - PUT)
@user_bp.route('/profile', methods=['PUT'])
@require_auth # This route requires authentication

def update_profile():
    current_user = g.user
    user_id = current_user['user_id']  

    data = request.get_json()
    full_name = data.get('full_name')
    phone = data.get('phone')

    if not full_name or str(full_name).strip() == '':
        return jsonify({'status': 'error', 'message': 'Full name is required'}), 400
    
    connection  = get_db_connection()
    try:
        with connection.cursor() as cursor:
            # Update user profile information in the database
            update_profile_sql = """
                UPDATE users
                SET full_name = %s, phone = %s
                WHERE user_id = %s
            """
            cursor.execute(update_profile_sql, (full_name, phone, user_id))
            
            connection.commit()
            return jsonify({'status': 'success', 'message': 'Profile updated successfully'}), 200
        
    except Exception as e:
        connection.rollback()
        return jsonify({'status': 'error', 'message': f'An error occurred: {str(e)}'}), 500
    
    finally:
        connection.close()

