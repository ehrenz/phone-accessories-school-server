from flask import Flask, jsonify
from flask_cors import CORS
from config import get_db_connection
from routes.auth_routes import auth_bp
from routes.user_routes import user_bp

app = Flask(__name__)
CORS(app)

app.register_blueprint(auth_bp, url_prefix='/api/auth')
app.register_blueprint(user_bp, url_prefix='/api/user')

@app.route('/api/health', methods=['GET'])
def health_check():
    db_status = 'unknown'
    db_time = None

    try:
        connection = get_db_connection()
        with connection.cursor() as cursor:

            # Test a simple query to check database connectivity and get the current time from the database
            cursor.execute("SELECT NOW() AS db_time")
            result = cursor.fetchone()

            db_time = str(result['db_time'])
            db_status = 'connected'
    
    except Exception as e:
        db_status = f"Connection error: {str(e)}"
        
    return jsonify({
        'status': 'success',
        'message': 'Connection successful',
        'connection_status': db_status,
        'database_time': db_time
    }), 200

if __name__ == '__main__':
    app.run(debug=True, port=5000)