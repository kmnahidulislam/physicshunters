<?php
$result = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mobile = $_POST['mobile'] ?? '';
    $password = $_POST['password'] ?? '';
    $targetUrl = $_POST['target_url'] ?? '';

    if (!$mobile || !$password || !$targetUrl) {
        $result = "Please fill in all required fields: mobile number, password, and target URL.";
    } else {
        // Create cookie file with better naming and cleanup
        $cookieFile = tempnam(sys_get_temp_dir(), 'phyhunt_cookie_');
        
        // Add cleanup function
        function cleanup_cookie_file($cookieFile) {
            if (file_exists($cookieFile)) {
                unlink($cookieFile);
            }
        }
        
        // Register cleanup function
        register_shutdown_function('cleanup_cookie_file', $cookieFile);

        // Step 1: Get CSRF token
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://www.phyhunt.com/auth/login/');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);  // Add timeout
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);  // Add connection timeout

        $response = curl_exec($ch);
        preg_match('/name="csrfmiddlewaretoken" value="(.+?)"/', $response, $matches);
        $csrfToken = $matches[1] ?? '';

        if (!$csrfToken) {
            $result = "Error: Could not retrieve CSRF token.";
        } else {
            // Step 2: Login
            $postData = http_build_query([
                'username' => $mobile,
                'password' => $password,
                'csrfmiddlewaretoken' => $csrfToken
            ]);

            curl_setopt($ch, CURLOPT_URL, 'https://www.phyhunt.com/auth/login/');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_REFERER, 'https://www.phyhunt.com/auth/login/');
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded'
            ]);

            $response = curl_exec($ch);

            // Check if login was successful
            if (strpos($response, 'dashboard') === false && strpos($response, 'কোর্স সমূহ') === false) {
                $result = "Login failed. Please check your mobile number and password.";
            } else {
                // Step 3: Visit target page and extract YouTube video IDs grouped by section
                curl_setopt($ch, CURLOPT_URL, $targetUrl);
                curl_setopt($ch, CURLOPT_POST, false);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);  // Add timeout for target URL
                $html = curl_exec($ch);
                
                // Check for session expiry or login redirect
                if (strpos($html, 'login') !== false || strpos($html, 'auth/login') !== false) {
                    $result = "Session expired. Please try again. If the problem persists, clear your browser cache and cookies.";
                } else if (curl_error($ch)) {
                    $result = "Network error: " . curl_error($ch) . ". Please check your internet connection and try again.";
                } else if (empty($html)) {
                    $result = "No content received from the target URL. Please check if the URL is correct.";
                } else {
                    // Parse HTML content
                    libxml_use_internal_errors(true);
                    $doc = new DOMDocument();
                    $doc->loadHTML($html);
                    $xpath = new DOMXPath($doc);

                    $sections = $xpath->query('//section[contains(@class, "lecture-section")]');

                    if ($sections->length === 0) {
                        $result = "No course sections found on this page.";
                    } else {
                        $courseSections = [];

                        foreach ($sections as $section) {
                            $heading = $xpath->query('.//h1', $section);
                            $sectionTitle = $heading->length ? trim($heading[0]->nodeValue) : "Unnamed Section";

                            $buttons = $xpath->query('.//button[contains(@class, "ytubes")]', $section);

                            if ($buttons->length > 0) {
                                $videos = [];
                                foreach ($buttons as $btn) {
                                    $videoId = $btn->getAttribute('data-link');
                                    $title = $btn->getAttribute('data-title');
                                    if (!empty($videoId)) {  // Only add videos with valid IDs
                                        $videos[] = [
                                            'id' => $videoId,
                                            'title' => $title ?: 'Untitled Video',
                                            'url' => "https://www.youtube.com/watch?v={$videoId}"
                                        ];
                                    }
                                }
                                if (!empty($videos)) {  // Only add sections with videos
                                    $courseSections[] = [
                                        'title' => $sectionTitle,
                                        'videos' => $videos
                                    ];
                                }
                            }
                        }

                        $result = $courseSections ?: "No YouTube video links found on this page.";
                    }
                }
            }

            curl_close($ch);
            unlink($cookieFile);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>PhyHunt Download</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#ffffff" media="(max-width: 767px)">
  <meta name="theme-color" content="#f5f5f5" media="(min-width: 768px)">
  <link rel="icon" type="image/png" href="logo.png">
  <link rel="apple-touch-icon" href="logo.png">
  <link rel="manifest" href="manifest.json">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="PhyHunt Download">
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', sans-serif;
      background: #ffffff;
      min-height: 100vh;
      margin: 0;
      padding: 0;
    }

    .container {
      max-width: 400px;
      width: 100%;
      min-height: 100vh;
      margin: 0 auto;
      padding: 40px 24px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      background: #ffffff;
    }

    /* Desktop Layout */
    @media (min-width: 768px) {
      body {
        background: #f5f5f5;
        padding: 0;
      }
      
      .container {
        max-width: 100%;
        min-height: auto;
        margin: 0;
        padding: 40px 20px;
        background: transparent;
        position: relative;
      }
      

      
      .desktop-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 50px;
        padding-bottom: 30px;
        border-bottom: 2px solid #e2e8f0;
      }
      
      .desktop-branding {
        display: flex;
        align-items: center;
        gap: 20px;
      }
      
      .desktop-branding .app-icon {
        width: 60px;
        height: 60px;
        margin: 0;
      }
      
      .desktop-branding .app-icon img {
        width: 60px;
        height: 60px;
      }
      
      .desktop-title-section {
        display: flex;
        flex-direction: column;
        gap: 5px;
      }
      
      .desktop-title-section .app-title {
        font-size: 28px;
        margin: 0;
        text-align: left;
      }
      
      .desktop-title-section .app-subtitle {
        font-size: 14px;
        margin: 0;
        text-align: left;
        color: #718096;
      }
      
      .desktop-main-content {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        align-items: start;
      }
      
      .desktop-form-section {
        background: #f8fafc;
        padding: 40px;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        position: relative;
      }
      

      
      .desktop-info-section {
        display: flex;
        flex-direction: column;
        gap: 30px;
      }
      
      .desktop-feature-card {
        background: #ffffff;
        padding: 30px;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        position: relative;
      }
      
      .desktop-feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
      }
      

      
      .desktop-feature-title {
        font-size: 20px;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 12px;
      }
      
      .desktop-feature-icon {
        width: 24px;
        height: 24px;
        fill: #2d3748;
      }
      
      .desktop-feature-description {
        color: #718096;
        line-height: 1.6;
        font-size: 15px;
      }
      
      .desktop-steps-section {
        background: #ffffff;
        padding: 30px;
        border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      }
      
      .desktop-steps-title {
        font-size: 20px;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 20px;
        text-align: center;
      }
      
      .desktop-results-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 40px;
        margin-top: 40px;
      }
      
      .desktop-results-header {
        background: #2d3748;
        color: white;
        padding: 40px;
        border-radius: 16px;
        text-align: center;
        box-shadow: 0 8px 25px rgba(45, 55, 72, 0.3);
      }
      
      .desktop-results-header h3 {
        color: white;
        font-size: 24px;
        margin-bottom: 10px;
      }
      
      .desktop-results-header p {
        color: rgba(255, 255, 255, 0.9);
        font-size: 16px;
      }
      
      .desktop-results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 30px;
      }
      
      .desktop-section-card {
        background: #ffffff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        border: 1px solid #e2e8f0;
      }
      
      .desktop-section-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(0, 0, 0, 0.15);
      }
      
      .desktop-section-header {
        background: #2d3748;
        color: white;
        padding: 25px 30px;
        display: flex;
        align-items: center;
        gap: 20px;
      }
      
      .desktop-section-number {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 16px;
      }
      
      .desktop-section-title {
        flex: 1;
        font-size: 20px;
        font-weight: 600;
        margin: 0;
      }
      
      .desktop-video-count {
        background: rgba(255, 255, 255, 0.2);
        padding: 6px 16px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: 500;
      }
      
      .desktop-videos-list {
        padding: 0;
      }
      
      .desktop-video-item {
        display: flex;
        align-items: center;
        padding: 20px 30px;
        border-bottom: 1px solid #f7fafc;
        gap: 20px;
        transition: all 0.2s ease;
      }
      
      .desktop-video-item:hover {
        background: #f8fafc;
      }
      
      .desktop-video-number {
        width: 32px;
        height: 32px;
        background: #2d3748;
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 600;
        flex-shrink: 0;
      }
      
      .desktop-video-info {
        flex: 1;
      }
      
      .desktop-video-title {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 10px;
        font-size: 16px;
        line-height: 1.4;
      }
      
      .desktop-video-url {
        display: flex;
        align-items: center;
        gap: 15px;
      }
      
      .desktop-video-url a {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #55cf43;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s ease;
        padding: 8px 16px;
        border-radius: 8px;
        background: rgba(85, 207, 67, 0.1);
      }
      
      .desktop-video-url a:hover {
        background: rgba(85, 207, 67, 0.2);
        color: #48b33a;
      }
      
      .desktop-copy-btn {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
      }
      
      .desktop-copy-btn:hover {
        background: #f7fafc;
        border-color: #cbd5e0;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      }
      
      .desktop-copy-btn svg {
        width: 16px;
        height: 16px;
        fill: #718096;
      }
      
      .desktop-back-button {
        background: #55cf43;
        color: white;
        border: none;
        padding: 16px 32px;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 40px auto 0;
        box-shadow: 0 4px 12px rgba(85, 207, 67, 0.3);
      }
      
      .desktop-back-button:hover {
        background: #48b33a;
        transform: translateY(-2px);
      }
      
      .desktop-social-section {
        margin-top: 50px;
        padding-top: 40px;
        border-top: 2px solid #e2e8f0;
      }
      
      .desktop-social-title {
        text-align: center;
        font-size: 20px;
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 30px;
      }
      
      .desktop-social-links {
        display: flex;
        justify-content: center;
        gap: 30px;
      }
      
      .desktop-social-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 24px;
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        text-decoration: none;
        color: #2d3748;
        font-weight: 600;
        font-size: 15px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
      }
      
      .desktop-social-link:hover {
        background: #2d3748;
        color: white;
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(45, 55, 72, 0.3);
      }
      
      .desktop-social-icon {
        width: 20px;
        height: 20px;
        fill: currentColor;
      }
      
      /* Hide mobile elements on desktop */
      .mobile-header,
      .mobile-form-section,
      .mobile-results-container,
      .mobile-back-button-container,
      .mobile-social-links {
        display: none;
      }
    }
    
    /* Mobile-specific styles */
    @media (max-width: 767px) {
      /* Hide desktop elements on mobile */
      .desktop-header,
      .desktop-main-content,
      .desktop-results-layout,
      .desktop-back-button,
      .desktop-social-section {
        display: none;
      }
      
      /* Show mobile elements */
      .mobile-header,
      .mobile-form-section,
      .mobile-results-container,
      .mobile-back-button-container,
      .mobile-social-links {
        display: block;
      }
      
      .mobile-social-links {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 24px;
        padding: 20px 0;
        border-top: 1px solid #e2e8f0;
      }
      
      .mobile-back-button-container {
        margin-bottom: 24px;
        text-align: center;
      }
    }

    .app-icon {
      width: 80px;
      height: 80px;
      background: transparent;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 24px;
    }

    .app-icon img {
      width: 80px;
      height: 80px;
      object-fit: contain;
    }

    .app-title {
      text-align: center;
      color: #2d3748;
      font-size: 32px;
      font-weight: 600;
      margin-bottom: 8px;
      letter-spacing: -0.5px;
    }

    .app-subtitle {
      text-align: center;
      color: #718096;
      font-size: 16px;
      margin-bottom: 40px;
      line-height: 1.5;
    }

    .steps-indicator {
      display: flex;
      justify-content: center;
      align-items: center;
      margin-bottom: 32px;
    }

    .step {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      font-size: 16px;
      margin: 0 8px;
    }

    .step.active {
      background: #55cf43;
      color: white;
    }

    .step.completed {
      background: #55cf43;
      color: white;
    }

    .step.inactive {
      background: #e2e8f0;
      color: #a0aec0;
    }

    .step-connector {
      width: 60px;
      height: 2px;
      background: #e2e8f0;
      transition: background-color 0.3s ease;
    }

    .step-connector.active {
      background: #55cf43;
    }

    .section-title {
      color: #2d3748;
      font-size: 24px;
      font-weight: 600;
      margin-bottom: 32px;
    }

    .section-subtitle {
      color: #2d3748;
      font-size: 18px;
      font-weight: 500;
      margin-bottom: 32px;
    }

    .form-group {
      margin-bottom: 24px;
    }

    .form-group label {
      display: block;
      font-size: 16px;
      font-weight: 500;
      color: #2d3748;
      margin-bottom: 8px;
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper input {
      width: 100%;
      padding: 16px 20px 16px 50px;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      font-size: 16px;
      background: #ffffff;
      transition: all 0.2s ease;
      outline: none;
      color: #2d3748;
    }

    .input-wrapper input:focus {
      border-color: #4a5568;
      box-shadow: 0 0 0 3px rgba(74, 85, 104, 0.1);
    }

    .input-wrapper input::placeholder {
      color: #a0aec0;
    }

    .input-icon {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      width: 20px;
      height: 20px;
      fill: #a0aec0;
    }

    .password-toggle {
      position: absolute;
      right: 16px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      padding: 4px;
      border-radius: 4px;
      transition: background-color 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .password-toggle:hover {
      background-color: #f7fafc;
    }

    .password-toggle svg {
      width: 20px;
      height: 20px;
      fill: #a0aec0;
    }

    .password-toggle:hover svg {
      fill: #2d3748;
    }

    .submit-button {
      width: 100%;
      padding: 16px;
      margin-top: 24px;
      background: #2d3748;
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .submit-button:hover {
      background: #1a202c;
      transform: translateY(-1px);
    }

    .submit-button:active {
      transform: translateY(0);
    }

    .submit-button svg {
      width: 16px;
      height: 16px;
      fill: white;
    }

    .result {
      margin-top: 32px;
      padding: 20px;
      background: #f7fafc;
      border-radius: 8px;
      border-left: 4px solid #55cf43;
    }

    .result.error {
      background: #fed7d7;
      border-left-color: #e53e3e;
    }

    .result pre {
      white-space: pre-wrap;
      font-size: 14px;
      line-height: 1.6;
      color: #2d3748;
      font-family: 'SF Mono', Monaco, monospace;
    }

    .login-link {
      text-align: center;
      margin-top: 24px;
      color: #718096;
      font-size: 14px;
    }

    .login-link a {
      color: #2d3748;
      text-decoration: none;
      font-weight: 500;
    }

    .login-link a:hover {
      text-decoration: underline;
    }

    /* Results styling */
    .results-container {
      margin-top: 32px;
      animation: fadeIn 0.5s ease-in-out;
    }

    .back-button-container {
      margin-bottom: 24px;
      text-align: center;
    }

    .back-button {
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 16px;
      background: #55cf43;
      border: none;
      border-radius: 8px;
      color: white;
      cursor: pointer;
      font-size: 16px;
      font-weight: 600;
      transition: all 0.2s ease;
      text-decoration: none;
    }

    .back-button:hover {
      background: #48b33a;
      transform: translateY(-1px);
    }

    .back-button:active {
      transform: translateY(0);
    }

    .back-icon {
      width: 16px;
      height: 16px;
      fill: white;
    }

    .results-header {
      text-align: center;
      margin-bottom: 24px;
      padding: 20px;
      background: #f7fafc;
      border-radius: 12px;
      border: 1px solid #e2e8f0;
    }

    .results-header h3 {
      color: #2d3748;
      font-size: 20px;
      font-weight: 600;
      margin-bottom: 8px;
    }

    .results-header p {
      color: #718096;
      font-size: 14px;
    }

    .section-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      margin-bottom: 20px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
      transition: all 0.2s ease;
    }

    .section-card:hover {
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      transform: translateY(-2px);
    }

    .section-header {
      padding: 20px;
      background: #2d3748;
      color: white;
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .section-number {
      width: 32px;
      height: 32px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      font-size: 14px;
    }

    .section-header .section-title {
      flex: 1;
      font-size: 18px;
      font-weight: 600;
      margin: 0;
      color: white;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
      letter-spacing: 0.5px;
    }

    .video-count {
      background: rgba(255, 255, 255, 0.2);
      padding: 4px 12px;
      border-radius: 16px;
      font-size: 12px;
      font-weight: 500;
    }

    .videos-list {
      padding: 0;
    }

    .video-item {
      display: flex;
      align-items: center;
      padding: 16px 20px;
      border-bottom: 1px solid #f7fafc;
      gap: 16px;
      transition: background-color 0.2s ease;
    }

    .video-item:hover {
      background-color: #f7fafc;
    }

    .video-item:last-child {
      border-bottom: none;
    }

    .video-number {
      width: 24px;
      height: 24px;
      background: #e2e8f0;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: 600;
      color: #2d3748;
      flex-shrink: 0;
    }

    .video-info {
      flex: 1;
    }

    .video-title {
      font-weight: 500;
      color: #2d3748;
      margin-bottom: 8px;
      line-height: 1.4;
    }

    .video-url {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .video-url a {
      display: flex;
      align-items: center;
      gap: 6px;
      color: #55cf43;
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: all 0.2s ease;
      padding: 8px 16px;
      border-radius: 8px;
      background: rgba(85, 207, 67, 0.1);
    }

    .video-url a:hover {
      background: rgba(85, 207, 67, 0.2);
      color: #48b33a;
    }

    .link-icon {
      width: 16px;
      height: 16px;
      fill: currentColor;
    }

    .copy-btn {
      background: none;
      border: 1px solid #e2e8f0;
      border-radius: 6px;
      padding: 6px;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .copy-btn:hover {
      background: #f7fafc;
      border-color: #cbd5e0;
    }

    .copy-btn svg {
      width: 14px;
      height: 14px;
      fill: #718096;
    }

    /* Social Media Links */
    .social-links {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 20px;
      margin-top: 32px;
      padding: 24px 0;
      border-top: 1px solid #e2e8f0;
    }

    .social-link {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 20px;
      background: #f7fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      text-decoration: none;
      color: #2d3748;
      font-weight: 500;
      font-size: 14px;
      transition: all 0.2s ease;
      min-width: 100px;
    }

    .social-link:hover {
      background: #2d3748;
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(45, 55, 72, 0.2);
    }

    .social-icon {
      width: 18px;
      height: 18px;
      fill: currentColor;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    @media (max-width: 480px) {
      .container {
        padding: 32px 20px;
        margin: 0;
        max-width: 100%;
      }

      .app-icon {
        width: 70px;
        height: 70px;
      }

      .app-icon img {
        width: 70px;
        height: 70px;
      }

      .app-title {
        font-size: 28px;
      }

      .app-subtitle {
        font-size: 15px;
      }

      .section-title {
        font-size: 22px;
      }

      .section-subtitle {
        font-size: 16px;
      }

      .step {
        width: 35px;
        height: 35px;
        font-size: 14px;
      }

      .step-connector {
        width: 40px;
      }

      /* Social Media Links Mobile */
      .mobile-social-links {
        flex-direction: column;
        gap: 12px;
        margin-top: 24px;
        padding: 20px 0;
        border-top: 1px solid #e2e8f0;
      }

      .mobile-social-links .social-link {
        width: 100%;
        padding: 14px 20px;
        min-width: auto;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <!-- Desktop Header (only visible on desktop) -->
    <div class="desktop-header">
      <div class="desktop-branding">
        <div class="app-icon">
          <img src="logo.png" alt="PhyHunt Logo">
        </div>
        <div class="desktop-title-section">
          <h1 class="app-title">PhyHunt Download</h1>
          <p class="app-subtitle">Extract and organize course content from physics hunters</p>
        </div>
      </div>
    </div>

    <!-- Mobile Header (only visible on mobile) -->
    <div class="mobile-header">
      <div class="app-icon">
        <img src="logo.png" alt="PhyHunt Logo">
      </div>
      <h1 class="app-title">PhyHunt Download</h1>
      <p class="app-subtitle">Extract and organize course content from physics hunters</p>
    </div>

    <!-- Steps Indicator -->
    <div class="steps-indicator">
      <div class="step <?php echo (!$result && $_SERVER['REQUEST_METHOD'] !== 'POST') ? 'inactive' : 'completed'; ?>">1</div>
      <div class="step-connector <?php echo ($_SERVER['REQUEST_METHOD'] === 'POST') ? 'active' : ''; ?>"></div>
      <div class="step <?php echo ($_SERVER['REQUEST_METHOD'] === 'POST' && !$result) ? 'active' : (($_SERVER['REQUEST_METHOD'] === 'POST' && $result) ? 'completed' : 'inactive'); ?>">2</div>
      <div class="step-connector <?php 
        $isSuccess = $result && is_array($result) && count($result) > 0;
        echo $isSuccess ? 'active' : ''; 
      ?>"></div>
      <div class="step <?php 
        $isSuccess = $result && is_array($result) && count($result) > 0;
        echo $isSuccess ? 'completed' : 'inactive'; 
      ?>">3</div>
    </div>

    <?php 
    // Only show form if there are no successful results (array results)
    $showForm = !$result || !is_array($result);
    ?>
    
    <?php if ($showForm): ?>
    <!-- Desktop Layout -->
    <div class="desktop-main-content">
      <div class="desktop-form-section">
        <form method="POST">
      <div class="form-group">
        <label>Mobile Number</label>
        <div class="input-wrapper">
          <svg class="input-icon" viewBox="0 0 24 24">
            <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
          </svg>
          <input type="text" name="mobile" placeholder="Enter mobile number" required>
        </div>
      </div>

      <div class="form-group">
        <label>Password</label>
        <div class="input-wrapper">
          <svg class="input-icon" viewBox="0 0 24 24">
            <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zM12 17c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zM15.1 8H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
          </svg>
          <input type="password" id="password" name="password" placeholder="Enter password" required>
          <button type="button" class="password-toggle" onclick="togglePassword()">
            <svg id="eye-icon" viewBox="0 0 24 24">
              <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
            </svg>
          </button>
        </div>
      </div>

      <div class="form-group">
        <label>Course URL</label>
        <div class="input-wrapper">
          <svg class="input-icon" viewBox="0 0 24 24">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
          </svg>
          <input type="text" name="target_url" placeholder="https://www.phyhunt.com/course/..." required>
        </div>
      </div>

          <button type="submit" class="submit-button">
            NEXT
            <svg viewBox="0 0 24 24">
              <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
            </svg>
          </button>
        </form>
      </div>
      
      <div class="desktop-info-section">
        <div class="desktop-steps-section">
          <div class="desktop-steps-title">How it works</div>
          <div class="steps-indicator">
            <div class="step <?php echo (!$result && $_SERVER['REQUEST_METHOD'] !== 'POST') ? 'inactive' : 'completed'; ?>">1</div>
            <div class="step-connector <?php echo ($_SERVER['REQUEST_METHOD'] === 'POST') ? 'active' : ''; ?>"></div>
            <div class="step <?php echo ($_SERVER['REQUEST_METHOD'] === 'POST' && !$result) ? 'active' : (($_SERVER['REQUEST_METHOD'] === 'POST' && $result) ? 'completed' : 'inactive'); ?>">2</div>
            <div class="step-connector <?php 
              $isSuccess = $result && is_array($result) && count($result) > 0;
              echo $isSuccess ? 'active' : ''; 
            ?>"></div>
            <div class="step <?php 
              $isSuccess = $result && is_array($result) && count($result) > 0;
              echo $isSuccess ? 'completed' : 'inactive'; 
            ?>">3</div>
          </div>
        </div>
        
        <div class="desktop-feature-card">
          <div class="desktop-feature-title">
            <svg class="desktop-feature-icon" viewBox="0 0 24 24">
              <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
            </svg>
            Secure Authentication
          </div>
          <div class="desktop-feature-description">
            Safely connect to your PhyHunt account using your existing credentials. We use secure authentication methods to protect your personal information.
          </div>
        </div>
        
        <div class="desktop-feature-card">
          <div class="desktop-feature-title">
            <svg class="desktop-feature-icon" viewBox="0 0 24 24">
              <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/>
            </svg>
            Organized Content
          </div>
          <div class="desktop-feature-description">
            Automatically organize video content by course sections, making it easy to find and access specific lessons from your physics courses.
          </div>
        </div>
        
        <div class="desktop-feature-card">
          <div class="desktop-feature-title">
            <svg class="desktop-feature-icon" viewBox="0 0 24 24">
              <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
            </svg>
            Easy Access
          </div>
          <div class="desktop-feature-description">
            Get direct YouTube links for all course videos with one-click copying. Access your educational content anytime, anywhere.
          </div>
        </div>
      </div>
    </div>
    
    <!-- Mobile Form (only visible on mobile) -->
    <div class="mobile-form-section">
      <form method="POST">
        <div class="form-group">
          <label>Mobile Number</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24">
              <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
            </svg>
            <input type="text" name="mobile" placeholder="Enter mobile number" required>
          </div>
        </div>

        <div class="form-group">
          <label>Password</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24">
              <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zM12 17c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zM15.1 8H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
            </svg>
            <input type="password" id="mobile-password" name="password" placeholder="Enter password" required>
            <button type="button" class="password-toggle" onclick="toggleMobilePassword()">
              <svg id="mobile-eye-icon" viewBox="0 0 24 24">
                <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
              </svg>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label>Course URL</label>
          <div class="input-wrapper">
            <svg class="input-icon" viewBox="0 0 24 24">
              <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
            </svg>
            <input type="text" name="target_url" placeholder="https://www.phyhunt.com/course/..." required>
          </div>
        </div>

        <button type="submit" class="submit-button">
          NEXT
          <svg viewBox="0 0 24 24">
            <path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6-1.41-1.41z"/>
          </svg>
        </button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($result): ?>
      <?php if (is_array($result)): ?>
        <!-- Desktop Results Layout -->
        <div class="desktop-results-layout">
          <div class="desktop-results-header">
            <h3>Course Content Extracted Successfully</h3>
            <p><?php echo count($result); ?> sections found with video content</p>
          </div>
          
          <div class="desktop-results-grid">
            <?php foreach ($result as $index => $section): ?>
              <div class="desktop-section-card">
                <div class="desktop-section-header">
                  <div class="desktop-section-number"><?php echo $index + 1; ?></div>
                  <h4 class="desktop-section-title"><?php echo htmlspecialchars($section['title']); ?></h4>
                  <div class="desktop-video-count"><?php echo count($section['videos']); ?> videos</div>
                </div>
                
                <div class="desktop-videos-list">
                  <?php foreach ($section['videos'] as $videoIndex => $video): ?>
                    <div class="desktop-video-item">
                      <div class="desktop-video-number"><?php echo $videoIndex + 1; ?></div>
                      <div class="desktop-video-info">
                        <div class="desktop-video-title"><?php echo htmlspecialchars($video['title']); ?></div>
                        <div class="desktop-video-url">
                          <a href="<?php echo htmlspecialchars($video['url']); ?>" target="_blank" rel="noopener">
                            <svg class="link-icon" viewBox="0 0 24 24">
                              <path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/>
                            </svg>
                            Watch on YouTube
                          </a>
                          <button class="desktop-copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($video['url']); ?>')">
                            <svg viewBox="0 0 24 24">
                              <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
                            </svg>
                          </button>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Mobile Results Layout -->
        <div class="mobile-results-container">
          <div class="results-header">
            <h3>Course Content Extracted Successfully</h3>
            <p><?php echo count($result); ?> sections found with video content</p>
          </div>
          
          <?php foreach ($result as $index => $section): ?>
            <div class="section-card">
              <div class="section-header">
                <div class="section-number"><?php echo $index + 1; ?></div>
                <h4 class="section-title"><?php echo htmlspecialchars($section['title']); ?></h4>
                <div class="video-count"><?php echo count($section['videos']); ?> videos</div>
              </div>
              
              <div class="videos-list">
                <?php foreach ($section['videos'] as $videoIndex => $video): ?>
                  <div class="video-item">
                    <div class="video-number"><?php echo $videoIndex + 1; ?></div>
                    <div class="video-info">
                      <div class="video-title"><?php echo htmlspecialchars($video['title']); ?></div>
                      <div class="video-url">
                        <a href="<?php echo htmlspecialchars($video['url']); ?>" target="_blank" rel="noopener">
                          <svg class="link-icon" viewBox="0 0 24 24">
                            <path d="M19 19H5V5h7V3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/>
                          </svg>
                          Watch on YouTube
                        </a>
                        <button class="copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($video['url']); ?>')">
                          <svg viewBox="0 0 24 24">
                            <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>
                          </svg>
                        </button>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="result <?php echo (strpos($result, 'Error:') === 0 || strpos($result, 'Login failed') === 0 || strpos($result, 'No course') === 0 || strpos($result, 'No YouTube') === 0 || strpos($result, 'Please fill') === 0) ? 'error' : ''; ?>">
          <pre><?php echo htmlspecialchars($result); ?></pre>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($result && is_array($result)): ?>
      <!-- Desktop Back Button -->
      <button class="desktop-back-button" onclick="startOver()">
        <svg class="back-icon" viewBox="0 0 24 24">
          <path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>
        </svg>
        Back to Form
      </button>

      <!-- Mobile Back Button -->
      <div class="mobile-back-button-container">
        <button class="back-button" onclick="startOver()">
          <svg class="back-icon" viewBox="0 0 24 24">
            <path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/>
          </svg>
          Back to Form
        </button>
      </div>
    <?php endif; ?>

    <div class="login-link">
      Already have results? <a href="#" onclick="startOver()">Start Over</a>
    </div>

    <!-- Desktop Social Media Links -->
    <div class="desktop-social-section">
      <div class="desktop-social-title">Connect with Us</div>
      <div class="desktop-social-links">
        <a href="mailto:sbx.feedback@gmail.com" target="_blank" rel="noopener" class="desktop-social-link">
          <svg class="desktop-social-icon" viewBox="0 0 24 24">
            <path d="M24 5.457v13.909c0 .904-.732 1.636-1.636 1.636h-3.819V11.73L12 16.64l-6.545-4.91v9.273H1.636C.732 21.003 0 20.271 0 19.367V5.457c0-.904.732-1.636 1.636-1.636h3.819l6.545 4.91 6.545-4.91h3.819c.904 0 1.636.732 1.636 1.636z"/>
          </svg>
          Gmail
        </a>
        <a href="https://github.com/Shakib-Uz-Zaman" target="_blank" rel="noopener" class="desktop-social-link">
          <svg class="desktop-social-icon" viewBox="0 0 24 24">
            <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
          </svg>
          GitHub
        </a>
        <a href="https://youtube.com/@sbx-group" target="_blank" rel="noopener" class="desktop-social-link">
          <svg class="desktop-social-icon" viewBox="0 0 24 24">
            <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
          </svg>
          YouTube
        </a>
      </div>
    </div>

    <!-- Mobile Social Media Links -->
    <div class="mobile-social-links">
      <a href="mailto:sbx.feedback@gmail.com" target="_blank" rel="noopener" class="social-link">
        <svg class="social-icon" viewBox="0 0 24 24">
          <path d="M24 5.457v13.909c0 .904-.732 1.636-1.636 1.636h-3.819V11.73L12 16.64l-6.545-4.91v9.273H1.636C.732 21.003 0 20.271 0 19.367V5.457c0-.904.732-1.636 1.636-1.636h3.819l6.545 4.91 6.545-4.91h3.819c.904 0 1.636.732 1.636 1.636z"/>
        </svg>
        Gmail
      </a>
      <a href="https://github.com/Shakib-Uz-Zaman" target="_blank" rel="noopener" class="social-link">
        <svg class="social-icon" viewBox="0 0 24 24">
          <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
        </svg>
        GitHub
      </a>
      <a href="https://youtube.com/@sbx-group" target="_blank" rel="noopener" class="social-link">
        <svg class="social-icon" viewBox="0 0 24 24">
          <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
        </svg>
        YouTube
      </a>
    </div>
  </div>

  <script>
    // Add form submission feedback for all forms
    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', function() {
        const submitButton = this.querySelector('.submit-button');
        if (submitButton) {
          submitButton.innerHTML = '<svg viewBox="0 0 24 24" style="width: 16px; height: 16px; fill: white; animation: spin 1s linear infinite;"><path d="M12,4V2A10,10 0 0,0 2,12H4A8,8 0 0,1 12,4Z"/></svg> PROCESSING...';
          submitButton.disabled = true;
          submitButton.style.backgroundColor = '#55cf43';
        }
        
        // Update step indicator during processing
        const steps = document.querySelectorAll('.step');
        const connectors = document.querySelectorAll('.step-connector');
        
        setTimeout(() => {
          steps[0].className = 'step completed';
          connectors[0].className = 'step-connector active';
          steps[1].className = 'step active';
        }, 500);
      });
    });

    // Check if results are successful and update step 3
    window.addEventListener('load', function() {
      const resultsContainer = document.querySelector('.results-container') || document.querySelector('.mobile-results-container');
      if (resultsContainer) {
        const steps = document.querySelectorAll('.step');
        const connectors = document.querySelectorAll('.step-connector');
        
        setTimeout(() => {
          steps[1].className = 'step completed';
          connectors[1].className = 'step-connector active';
          steps[2].className = 'step completed';
        }, 1000);
      }
    });

    // Add input focus effects
    document.querySelectorAll('input').forEach(input => {
      input.addEventListener('focus', function() {
        this.parentNode.style.transform = 'translateY(-2px)';
        this.parentNode.style.boxShadow = '0 4px 12px rgba(74, 85, 104, 0.15)';
      });
      
      input.addEventListener('blur', function() {
        this.parentNode.style.transform = 'translateY(0)';
        this.parentNode.style.boxShadow = 'none';
      });
    });

    // Toggle password visibility for desktop
    function togglePassword() {
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eye-icon');
      
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        // Change to "eye-off" icon (eye with slash)
        eyeIcon.innerHTML = '<path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/>';
      } else {
        passwordInput.type = 'password';
        // Change back to normal "eye" icon
        eyeIcon.innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>';
      }
    }

    // Toggle password visibility for mobile
    function toggleMobilePassword() {
      const passwordInput = document.getElementById('mobile-password');
      const eyeIcon = document.getElementById('mobile-eye-icon');
      
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        // Change to "eye-off" icon (eye with slash)
        eyeIcon.innerHTML = '<path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/>';
      } else {
        passwordInput.type = 'password';
        // Change back to normal "eye" icon
        eyeIcon.innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>';
      }
    }

    // Start Over function
    function startOver() {
      // Since form is conditionally hidden via PHP, we need to reload the page
      // to show the form again
      window.location.href = window.location.pathname;
    }

    // Copy URL to clipboard
    function copyToClipboard(url) {
      navigator.clipboard.writeText(url).then(function() {
        // Show success feedback
        event.target.closest('.copy-btn').style.background = '#55cf43';
        event.target.closest('.copy-btn').querySelector('svg').style.fill = 'white';
        
        setTimeout(() => {
          event.target.closest('.copy-btn').style.background = '';
          event.target.closest('.copy-btn').querySelector('svg').style.fill = '';
        }, 1000);
      }).catch(function() {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = url;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
      });
    }

    // Register Service Worker for PWA
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js')
          .then(function(registration) {
            console.log('ServiceWorker registration successful with scope: ', registration.scope);
          })
          .catch(function(error) {
            console.log('ServiceWorker registration failed: ', error);
          });
      });
    }

    // Add PWA install prompt
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', (e) => {
      // Prevent Chrome 67 and earlier from automatically showing the prompt
      e.preventDefault();
      // Stash the event so it can be triggered later
      deferredPrompt = e;
      
      // Don't show banner on results page
      const resultsContainer = document.querySelector('.results-container') || document.querySelector('.mobile-results-container') || document.querySelector('.desktop-results-layout');
      if (resultsContainer) {
        return;
      }
      
      // Create install banner
      const installBanner = document.createElement('div');
      installBanner.innerHTML = `
        <div style="display: flex; align-items: center; gap: 15px;">
          <img src="logo.png" alt="PhyHunt Logo" style="width: 40px; height: 40px; border-radius: 8px; background: white; padding: 4px;">
          <div style="flex: 1; color: white;">
            <div style="font-weight: 600; font-size: 16px;">PhyHunt Download</div>
            <div style="font-size: 12px; opacity: 0.8;">Install for faster access</div>
          </div>
          <button id="install-open-btn" style="
            background: white;
            color: #2d3447;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
          ">Open</button>
          <button id="install-close-btn" style="
            background: transparent;
            color: white;
            border: none;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
            padding: 5px 8px;
            line-height: 1;
          ">×</button>
        </div>
      `;
      installBanner.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        background: #2d3447;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        padding: 12px 16px;
        z-index: 1000;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        animation: slideDown 0.3s ease-out;
      `;
      
      // Add body class to push content down
      document.body.classList.add('pwa-banner-visible');
      
      // Add animation and spacing styles
      const style = document.createElement('style');
      style.textContent = `
        @keyframes slideDown {
          from {
            transform: translateY(-100%);
            opacity: 0;
          }
          to {
            transform: translateY(0);
            opacity: 1;
          }
        }
        
        @keyframes slideUp {
          from {
            transform: translateY(0);
            opacity: 1;
          }
          to {
            transform: translateY(-100%);
            opacity: 0;
          }
        }
        
        .slide-up {
          animation: slideUp 0.3s ease-out forwards;
        }
        
        .pwa-banner-visible {
          padding-top: 70px;
        }
        
        .pwa-banner-visible .container {
          margin-top: 0;
        }
      `;
      document.head.appendChild(style);
      
      // Open button functionality
      installBanner.querySelector('#install-open-btn').addEventListener('click', (e) => {
        // Hide the banner with animation
        installBanner.classList.add('slide-up');
        setTimeout(() => {
          if (installBanner.parentNode) {
            installBanner.parentNode.removeChild(installBanner);
          }
          // Remove body class when banner is removed
          document.body.classList.remove('pwa-banner-visible');
        }, 300);
        
        // Show the install prompt
        deferredPrompt.prompt();
        // Wait for the user to respond to the prompt
        deferredPrompt.userChoice.then((choiceResult) => {
          if (choiceResult.outcome === 'accepted') {
            console.log('User accepted the install prompt');
          } else {
            console.log('User dismissed the install prompt');
          }
          deferredPrompt = null;
        });
      });
      
      // Close button functionality
      installBanner.querySelector('#install-close-btn').addEventListener('click', (e) => {
        installBanner.classList.add('slide-up');
        setTimeout(() => {
          if (installBanner.parentNode) {
            installBanner.parentNode.removeChild(installBanner);
          }
          // Remove body class when banner is removed
          document.body.classList.remove('pwa-banner-visible');
        }, 300);
      });
      
      // Hover effect for Open button
      const openBtn = installBanner.querySelector('#install-open-btn');
      openBtn.addEventListener('mouseenter', function() {
        this.style.background = '#f0f0f0';
      });
      openBtn.addEventListener('mouseleave', function() {
        this.style.background = 'white';
      });
      
      document.body.appendChild(installBanner);
    });

    // Handle PWA install success
    window.addEventListener('appinstalled', (evt) => {
      console.log('PhyHunt Download app was installed');
    });

    // Enhanced session and error handling
    function handleSessionExpiration() {
      const errorMessage = document.querySelector('.error-message');
      if (errorMessage && errorMessage.textContent.includes('Session expired')) {
        // Show session expired dialog
        showSessionExpiredDialog();
      }
    }

    function showSessionExpiredDialog() {
      const dialog = document.createElement('div');
      dialog.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 10000;
      `;
      
      dialog.innerHTML = `
        <div style="
          background: white;
          padding: 30px;
          border-radius: 12px;
          box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
          max-width: 400px;
          width: 90%;
          text-align: center;
        ">
          <h3 style="margin: 0 0 20px 0; color: #2d3447;">Session Expired</h3>
          <p style="margin: 0 0 20px 0; color: #4a5568; line-height: 1.5;">
            Your session has expired. This can happen when the app hasn't been used for some time. 
            Please try again or clear your browser cache and cookies.
          </p>
          <div style="display: flex; gap: 10px; justify-content: center;">
            <button onclick="location.reload()" style="
              background: #55cf43;
              color: white;
              border: none;
              padding: 10px 20px;
              border-radius: 6px;
              cursor: pointer;
              font-weight: 600;
            ">Try Again</button>
            <button onclick="clearAppData()" style="
              background: #e53e3e;
              color: white;
              border: none;
              padding: 10px 20px;
              border-radius: 6px;
              cursor: pointer;
              font-weight: 600;
            ">Clear Cache</button>
          </div>
        </div>
      `;
      
      document.body.appendChild(dialog);
    }

    function clearAppData() {
      // Clear service worker cache
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(registrations => {
          registrations.forEach(registration => {
            registration.unregister();
          });
        });
      }
      
      // Clear browser cache
      if ('caches' in window) {
        caches.keys().then(cacheNames => {
          cacheNames.forEach(cacheName => {
            caches.delete(cacheName);
          });
        });
      }
      
      // Clear localStorage and sessionStorage
      localStorage.clear();
      sessionStorage.clear();
      
      // Show success message and reload
      alert('Cache cleared successfully. The page will now reload.');
      location.reload(true);
    }

    // Check for session expiration on page load
    window.addEventListener('load', handleSessionExpiration);
    
    // Enhanced form submission with retry logic
    document.querySelectorAll('form').forEach(form => {
      form.addEventListener('submit', function(e) {
        const submitButton = this.querySelector('.submit-button');
        if (submitButton) {
          // Store original form data for retry
          const formData = new FormData(this);
          window.lastFormData = formData;
          
          // Add timeout handling
          setTimeout(() => {
            if (submitButton.disabled) {
              submitButton.innerHTML = 'PROCESSING... (This may take a moment)';
            }
          }, 10000); // Show additional message after 10 seconds
        }
      });
    });

  </script>

  <style>
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</body>
</html>
