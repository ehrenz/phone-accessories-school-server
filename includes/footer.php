<?php

// Function: Global layout footer and script loading

?>
    </main> 
    
    <footer style="background: #fff; color: #111; padding: 60px 0 30px; margin-top: 80px; font-family: 'Arial', sans-serif; border-top: 1px solid #eee;">
        <div style="max-width: 1200px; margin: 0 auto; padding: 0 32px; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px;">
            
            <!-- Brand Section -->
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <a href="/phone_accessories/index.php" style="text-decoration: none; display: inline-block;">
                    <img src="/phone_accessories/admin/home/logo.png" alt="PAS Logo" style="max-width: 120px; height: auto;">
                </a>
                <p style="color: #444; font-size: 14px; line-height: 1.6; margin: 0; font-weight: 500;">
                    Your premium destination for high-quality phone accessories. From crystal clear audio to robust protection, we've got your devices covered.
                </p>
            </div>

            <!-- Socials -->
            <div>
                <h4 style="color: #111; font-size: 18px; font-weight: 900; margin-bottom: 25px; text-transform: uppercase; letter-spacing: 1.5px; border-bottom: 2px solid #e74c3c; display: inline-block; padding-bottom: 5px;">Socials</h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px;">
                    <li><span class="footer-social-link">Instagram</span></li>
                    <li><span class="footer-social-link">Facebook</span></li>
                    <li><span class="footer-social-link">TikTok</span></li>
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h4 style="color: #111; font-size: 18px; font-weight: 900; margin-bottom: 25px; text-transform: uppercase; letter-spacing: 1.5px; border-bottom: 2px solid #e74c3c; display: inline-block; padding-bottom: 5px;">Get in touch</h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px;">
                    <li style="color: #111; font-size: 14px; font-weight: 600;">📍 PAS Office, Taichung City</li>
                    <li style="color: #111; font-size: 14px; font-weight: 600;">📧 support@pas.com</li>
                    <li style="color: #111; font-size: 14px; font-weight: 600;">📞 +886 123456</li>
                </ul>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div style="max-width: 1200px; margin: 60px auto 0; padding: 25px 32px 0; border-top: 1px solid #eee; text-align: center;">
            <p style="color: #888; font-size: 13px; margin: 0;">&copy; <?= date('Y') ?> PAS - Phone Accessories Shop. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="/phone_accessories/assets/js/main.js"></script>
</body>
</html>
