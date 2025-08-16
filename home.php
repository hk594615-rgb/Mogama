<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>شركة إسناد المدن للمقاولات - شريكك الموثوق في عالم المقاولات</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Modern & Minimalistic Styling */
        :root {
            --primary-color: #004D7A; /* Deep Ocean Blue */
            --secondary-color: #0077B6; /* Sky Blue */
            --accent-color: #FCA311; /* Vibrant Orange-Yellow */
            --light-bg: #F0F2F5; /* Light Grey Background */
            --dark-bg: #1A202C; /* Dark Charcoal Background */
            --text-dark: #333;
            --text-light: #ECEFF1;
            --white: #ffffff;
            --shadow-light: 0 8px 25px rgba(0, 0, 0, 0.1);
            --shadow-dark: 0 8px 30px rgba(0, 0, 0, 0.4);
            --border-radius: 10px;
            --transition-speed: 0.4s ease-in-out;
        }

        body.dark-mode {
            --primary-color: #5DADE2; /* Lighter Blue for Dark Mode */
            --secondary-color: #85C1E9;
            --accent-color: #FFC300; /* Gold for Dark Mode */
            --light-bg: #2D3748; /* Darker Grey Background */
            --dark-bg: #1A202C;
            --text-dark: #ECEFF1;
            --text-light: #333;
            --white: #86858A; /* Darker card background */
            --shadow-light: 0 8px 25px rgba(0, 0, 0, 0.4);
            --shadow-dark: 0 8px 30px rgba(0, 0, 0, 0.7);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Tajawal', sans-serif;
            line-height: 1.7;
            color: var(--text-dark);
            background-color: var(--light-bg);
            direction: rtl; /* Arabic RTL */
            transition: background-color var(--transition-speed), color var(--transition-speed);
            overflow-x: hidden; /* Prevent horizontal scroll */
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 25px; /* Added padding for smaller screens */
        }

        /* Reusable Components */
        .section-heading {
            font-size: 3.5em; /* Larger heading */
            margin-bottom: 50px;
            color: var(--primary-color);
            position: relative;
            padding-bottom: 15px;
            display: inline-block; /* To apply margin auto for after pseudo-element */
        }

        .section-heading::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px; /* Wider underline */
            height: 5px; /* Thicker underline */
            background-color: var(--accent-color);
            border-radius: 3px;
        }
        
        /* Header & Navigation */
       header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            padding: 15px 30px;
            background-color: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            width: 100%; /* Ensure header takes full width */
            transition: background-color var(--transition-speed), box-shadow var(--transition-speed);
        }

        header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%; /* Ensure container takes full width */
        }

        .logo {
            font-family: 'Poppins', sans-serif;
            font-size: 2.2em;
            font-weight: 800;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            letter-spacing: -1px;
            flex-shrink: 0; /* Prevent logo from shrinking */
        }

        .logo span {
            color: var(--accent-color);
            margin-right: 5px; /* Adjusted for RTL */
        }
        
        .navbar ul {
            list-style: none;
            display: flex;
            margin: 0;
            padding: 0; /* Ensure no default padding */
            flex-wrap: wrap; /* Allow navigation items to wrap */
            justify-content: flex-end; /* Align items to the right in RTL */
        }

        .navbar ul li {
            margin-right: 30px; /* Spacing for RTL */
            margin-bottom: 10px; /* Add some bottom margin for wrapped items */
        }

        .navbar ul li:last-child {
            margin-right: 0;
        }

        .navbar ul li a {
            color: var(--text-dark);
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1em;
            position: relative;
            transition: color var(--transition-speed);
        }

        .navbar ul li a::after {
            content: '';
            position: absolute;
            right: 0; /* Starts from right for RTL */
            bottom: -8px;
            width: 0;
            height: 3px;
            background-color: var(--accent-color);
            transition: width var(--transition-speed);
        }

        .navbar ul li a:hover::after {
            width: 100%;
            left: auto; /* Ensures the line expands from right to left */
        }

        .navbar ul li a:hover {
            color: var(--accent-color);
        }

        /* Login Button */
        .login-btn {
           background-color: var(--secondary-color);
            color: var(--white);
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1em;
            margin-left: 20px; /* Adjusted for RTL */
            transition: background-color var(--transition-speed);
            white-space: nowrap; /* Prevent breaking into new line */
            flex-shrink: 0; /* Prevent shrinking */
        }
        .login-btn:hover {
            background-color: var(--primary-color);
        }

        /* Theme Toggle */
        .theme-toggle {
            display: flex;
            align-items: center;
            flex-shrink: 0; /* Prevent shrinking */
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 28px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.4s;
            border-radius: 28px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            right: 4px; /* Adjusted for RTL */
            bottom: 4px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary-color);
        }

        input:checked + .slider:before {
            transform: translateX(-22px); /* Adjusted for RTL */
        }

        /* Sun/Moon Icons for Theme Toggle */
        .slider-icons {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5px;
            pointer-events: none; /* Allow clicks to pass through to slider */
        }

        .slider-icons .fa-moon,
        .slider-icons .fa-sun {
            font-size: 1em;
            color: #fff;
            transition: opacity 0.4s ease;
        }

        .fa-sun {
            opacity: 0; /* Hidden by default in light mode */
        }
        .fa-moon {
            opacity: 1; /* Visible by default in light mode */
        }

        input:checked ~ .slider-icons .fa-moon {
            opacity: 0; /* Hide moon in dark mode */
        }
        input:checked ~ .slider-icons .fa-sun {
            opacity: 1; /* Show sun in dark mode */
        }


        /* Image Carousel / News Slider */
        #image-carousel {
            width: 100%;
            height: 450px; /* Fixed height for the carousel */
            overflow: hidden;
            position: relative;
            margin-bottom: 40px;
            background-color: #000; /* Fallback for no image */
        }

        #image-carousel img {
            width: 100%;
            height: 100%;
            object-fit: cover; /* Ensures image covers the area */
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
            transition: opacity 1s ease-in-out; /* Smooth fade effect */
        }

        #image-carousel img.active {
            opacity: 1;
        }


        /* Hero Section */
        #home {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('images/hero.png') center/cover no-repeat fixed; /* High-res background image */
            color: var(--text-light);
            min-height: 85vh; /* Adjusted for better mobile view */
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            position: relative;
            margin-top: -40px; /* Adjust to bring hero up after carousel */
        }

        #home .hero-content {
            max-width: 900px;
            padding: 40px;
            background: rgba(0, 0, 0, 0.4); /* Semi-transparent overlay */
            border-radius: var(--border-radius);
            animation: fadeIn 1s ease-out;
        }

        #home h1 {
            font-family: 'Tajawal', sans-serif;
            font-size: 4.8em;
            margin-bottom: 25px;
            font-weight: 900;
            text-shadow: 0 4px 10px rgba(0, 0, 0, 0.5);
            line-height: 1.2;
        }

        #home p {
            font-size: 1.5em;
            margin-bottom: 40px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            font-weight: 400;
        }

        .btn-primary, .btn-secondary {
            display: inline-block;
            padding: 15px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1em;
            transition: all var(--transition-speed);
            border: none;
            cursor: pointer;
            text-align: center;
        }

        .btn-primary {
            background-color: var(--accent-color);
            color: var(--white);
            margin: 0 10px;
        }

        .btn-primary:hover {
            background-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-light);
        }

        .btn-secondary {
            background-color: transparent;
            color: var(--white);
            border: 2px solid var(--white);
            margin: 0 10px;
        }

        .btn-secondary:hover {
            background-color: var(--white);
            color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-light);
        }

        /* General Section Styles */
        section {
            padding: 80px 0;
            text-align: center;
            background-color: var(--white);
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }

        /* About Us Section */
        #about-us .content {
            display: flex;
            flex-direction: row-reverse; /* Image on left, text on right for RTL */
            gap: 50px;
            align-items: center;
            padding: 0 20px; /* Inner padding */
        }

        #about-us .text-content {
            flex: 2;
            text-align: justify;
            padding: 20px;
        }

        #about-us .text-content h3 {
            font-size: 2.5em;
            color: var(--primary-color);
            margin-bottom: 25px;
            text-align: right; /* Heading aligns right */
        }

        #about-us .text-content p {
            font-size: 1.15em;
            line-height: 1.8;
            margin-bottom: 20px;
            color: var(--text-dark);
        }

        #about-us .image-content {
            flex: 1;
            min-width: 350px; /* Ensure image is not too small */
        }

        #about-us .image-content img {
            max-width: 100%;
            height: auto;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: transform 0.3s ease;
        }

        #about-us .image-content img:hover {
            transform: scale(1.03);
        }

        /* Goals, Vision, Mission, Values Sections (Text-only) */
        .text-section .content {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px;
            text-align: justify; /* Aligns paragraph text */
        }

        .text-section p, .text-section ul {
            font-size: 1.2em;
            line-height: 1.9;
            color: var(--text-dark);
            margin-bottom: 20px;
        }

        .text-section ul {
            list-style: none; /* Remove default bullet */
            padding-right: 0;
        }

        .text-section ul li {
            position: relative;
            padding-right: 30px; /* Space for custom bullet */
            margin-bottom: 12px;
            text-align: justify;
        }

        .text-section ul li::before {
            content: "\f00c"; /* Checkmark icon */
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            color: var(--accent-color);
            position: absolute;
            right: 0;
            top: 5px; /* Adjust vertical alignment */
        }

        /* CEO Info Section */
        #ceo-info {
            background-color: var(--light-bg); /* Lighter background for contrast */
            padding: 80px 0;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: background-color var(--transition-speed);
        }

        body.dark-mode #ceo-info {
            background-color: var(--white); /* Darker background in dark mode */
        }

        #ceo-info .content {
            display: flex;
            flex-direction: row-reverse; /* Image on left, text on right for RTL */
            gap: 50px;
            align-items: center;
            padding: 0 20px;
        }

        #ceo-info .image-box {
            flex: 1;
            min-width: 350px;
            text-align: center;
        }

        #ceo-info .image-box img {
             max-width: 600%; /* هذا هو السطر الذي سنعدله */
            height: 500px;
            border-radius: var(--border-radius); /* Rounded corners */
            box-shadow: var(--shadow-dark); /* Stronger shadow for impact */
            border: 5px solid var(--white); /* White border around image */
            transition: transform 0.3s ease;
        }

        body.dark-mode #ceo-info .image-box img {
            border-color: var(--dark-bg);
        }

        #ceo-info .image-box img:hover {
            transform: scale(1.02);
        }

        #ceo-info .text-box {
            flex: 2;
            text-align: justify;
            padding: 20px;
            background-color: var(--white); /* Card-like background */
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: background-color var(--transition-speed);
        }

        body.dark-mode #ceo-info .text-box {
            background-color: var(--dark-bg);
        }

        #ceo-info .text-box h3 {
            font-size: 2.1em;
            color: var(--primary-color);
            margin-bottom: 20px;
            text-align: right;
            border-bottom: 3px solid var(--accent-color);
            padding-bottom: 10px;
            display: inline-block;
        }

        #ceo-info .text-box p {
            font-size: 1.15em;
            line-height: 1.8;
            color: var(--text-dark);
            margin-bottom: 15px;
        }

        /* Services Section */
        #services .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        #services .service-item {
            background-color: var(--light-bg);
            padding: 35px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: transform var(--transition-speed), background-color var(--transition-speed);
            text-align: center;
            border: 1px solid rgba(0, 0, 0, 0.05); /* Subtle border */
        }

        body.dark-mode #services .service-item {
            background-color: var(--white);
            border-color: rgba(255, 255, 255, 0.1);
        }

        #services .service-item:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: var(--shadow-dark);
        }

        #services .service-item i {
            font-size: 3.5em;
            color: var(--accent-color);
            margin-bottom: 25px;
            transition: color var(--transition-speed);
        }

        #services .service-item h3 {
            font-size: 1.9em;
            color: var(--primary-color);
            margin-bottom: 15px;
            font-weight: 700;
        }

        #services .service-item p {
            font-size: 1.05em;
            color: var(--text-dark);
            line-height: 1.7;
        }

        /* Our Projects Section (Featured Projects) */
        #our-projects .project-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); /* Larger items */
            gap: 40px; /* More spacing */
            margin-top: 50px;
        }

        #our-projects .project-card {
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            overflow: hidden;
            transition: transform var(--transition-speed), box-shadow var(--transition-speed);
            text-align: right;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        body.dark-mode #our-projects .project-card {
            background-color: var(--white);
            border-color: rgba(255, 255, 255, 0.1);
        }

        #our-projects .project-card:hover {
            transform: translateY(-15px) scale(1.01);
            box-shadow: var(--shadow-dark);
        }

        #our-projects .project-card img {
            width: 100%;
            height: 250px; /* Consistent height for images */
            object-fit: cover;
            display: block;
            transition: transform 0.4s ease-in-out;
        }

        #our-projects .project-card:hover img {
            transform: scale(1.08); /* Subtle zoom on hover */
        }

        #our-projects .project-content {
            padding: 30px;
        }

        #our-projects .project-content h3 {
            font-size: 1.8em;
            color: var(--primary-color);
            margin-bottom: 12px;
            font-weight: 700;
        }

        #our-projects .project-content p {
            font-size: 1.05em;
            color: var(--text-dark);
            line-height: 1.7;
            text-align: justify;
        }

        #our-projects .more-projects-btn {
            margin-top: 60px;
        }

        /* Clients Section */
        #clients .clients-logo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); /* Larger logos */
            gap: 30px;
            margin-top: 50px;
            align-items: center;
            justify-content: center;
        }

        #clients .client-logo-item {
            text-align: center;
            padding: 25px;
            background-color: var(--light-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            transition: transform var(--transition-speed), background-color var(--transition-speed);
          
        }
        body.dark-mode #clients .client-logo-item {
            background-color: var(--white);
          
        }

 
        #clients .client-logo-item img {
              max-width: 120px;
            height: auto;
            /* تم حذف filter هنا */
            transition: transform var(--transition-speed);
        }

        #clients .client-logo-item:hover img {
            filter: grayscale(0%); /* Color on hover */
        }

        #clients .client-logo-item p {
            margin-top: 15px;
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.1em;
        }

        /* Contact Section */
        #contact .contact-layout {
            display: flex;
            flex-direction: row-reverse; /* Map left, form right */
            gap: 40px;
            margin-top: 50px;
        }

        #contact .contact-info-block {
            flex: 1;
            background-color: var(--white);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            text-align: right;
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }
        body.dark-mode #contact .contact-info-block {
            background-color: var(--white);
            border-color: rgba(255, 255, 255, 0.1);
        }

        #contact .contact-info-block h3 {
            font-size: 2em;
            color: var(--primary-color);
            margin-bottom: 30px;
            text-align: center;
        }

        #contact .contact-info-item {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
            font-size: 1.15em;
            color: var(--text-dark);
            flex-direction: row-reverse; /* Icon right, text left */
            gap: 20px;
        }

        #contact .contact-info-item i {
            font-size: 1.8em;
            color: var(--accent-color);
            margin-left: 15px; /* Space from text */
            min-width: 30px; /* Ensure icon alignment */
        }

        #contact .contact-info-item p {
            margin: 0;
            text-align: justify;
        }

        #contact .contact-form-block {
            flex: 1.5; /* Larger form area */
            background-color: var(--white);
            padding: 40px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }
        body.dark-mode #contact .contact-form-block {
            background-color: var(--white);
            border-color: rgba(255, 255, 255, 0.1);
        }

        #contact .contact-form-block h3 {
            font-size: 2em;
            color: var(--primary-color);
            margin-bottom: 30px;
            text-align: center;
        }

        #contact .form-group {
            margin-bottom: 25px;
            text-align: right;
        }

        #contact .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.05em;
        }

        #contact .form-group input,
        #contact .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: 'Tajawal', sans-serif;
            font-size: 1em;
            color: var(--text-dark);
            background-color: var(--light-bg);
            transition: border-color var(--transition-speed), background-color var(--transition-speed);
        }
        body.dark-mode #contact .form-group input,
        body.dark-mode #contact .form-group textarea {
            background-color: var(--dark-bg);
            border-color: #555;
            color: var(--text-light);
        }

        #contact .form-group input:focus,
        #contact .form-group textarea:focus {
            border-color: var(--secondary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 119, 182, 0.2);
        }

        #contact .btn-submit {
            background-color: var(--accent-color);
            color: var(--white);
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: 700;
            width: auto;
            transition: background-color var(--transition-speed), transform 0.3s ease;
            border: none;
            cursor: pointer;
        }

        #contact .btn-submit:hover {
            background-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: var(--shadow-light);
        }

        .form-status-message {
            margin-top: 25px;
            padding: 15px 25px;
            border-radius: 8px;
            display: none;
            text-align: center;
            font-size: 1.1em;
        }

        .form-status-message.alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .form-status-message.alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        #contact .map-container {
            height: 450px; /* Taller map */
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-light);
            margin-top: 40px; /* Space from contact form/info */
        }

        #contact .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Footer */
        footer {
            background-color: var(--primary-color);
            color: var(--text-light);
            text-align: center;
            padding: 40px 0;
            margin-top: 40px;
            border-radius: var(--border-radius);
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }

        footer p {
            margin-bottom: 20px;
            font-size: 1.05em;
        }

        .social-icons a {
            color: var(--text-light);
            font-size: 1.8em;
            margin: 0 15px;
            transition: color var(--transition-speed), transform 0.3s ease;
        }

        .social-icons a:hover {
            color: var(--accent-color);
            transform: translateY(-5px);
        }

        /* Modal (Popup) for All Projects */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1001; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow-y: auto; /* Enable scroll if needed */
            background-color: rgba(0, 0, 0, 0.7); /* Black w/ opacity */
            backdrop-filter: blur(8px); /* Blur effect */
            -webkit-backdrop-filter: blur(8px); /* Safari support */
            padding-top: 40px; /* Space from top */
        }

        .modal-content {
            background-color: var(--white);
            margin: 5% auto; /* 5% from top and centered */
            padding: 40px;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 950px; /* Larger modal */
            box-shadow: var(--shadow-dark);
            position: relative;
            animation: slideInFromTop 0.6s ease-out; /* Smooth entrance */
            transition: background-color var(--transition-speed), color var(--transition-speed);
        }
        body.dark-mode .modal-content {
            background-color: var(--dark-bg);
        }

        .close-button {
            color: #aaa;
            float: left; /* Aligned left for RTL */
            font-size: 38px; /* Larger close button */
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-button:hover,
        .close-button:focus {
            color: var(--primary-color);
            text-decoration: none;
        }

        .modal-content h2 {
            font-size: 2.8em;
            color: var(--primary-color);
            margin-bottom: 30px;
            text-align: center;
            border-bottom: 3px solid var(--accent-color);
            padding-bottom: 15px;
            display: inline-block;
        }

        .modal-body {
            margin-top: 20px;
            text-align: right; /* RTL text alignment */
        }

        .modal-body .project-category-modal {
            font-size: 1.8em;
            color: var(--secondary-color);
            margin-top: 35px;
            margin-bottom: 20px;
            border-bottom: 2px solid rgba(0, 119, 182, 0.3); /* Lighter border */
            padding-bottom: 10px;
            font-weight: 700;
        }

        .modal-body .projects-list-modal {
            list-style: none; /* Remove default bullets */
            padding-right: 0;
            margin-bottom: 30px;
        }

        .modal-body .projects-list-modal li {
            position: relative;
            padding-right: 35px; /* Space for custom bullet */
            margin-bottom: 12px;
            font-size: 1.15em;
            color: var(--text-dark);
            line-height: 1.7;
            text-align: justify;
        }

        .modal-body .projects-list-modal li::before {
            content: "\f111"; /* Circle icon */
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            color: var(--accent-color);
            position: absolute;
            right: 0;
            top: 5px;
            font-size: 0.8em; /* Smaller icon */
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInFromTop {
            from { opacity: 0; transform: translateY(-50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Side Menu Styles */
        .side-menu {
            height: 100%;
            width: 0; /* Initially hidden */
            position: fixed;
            z-index: 1002; /* Above header */
            top: 0;
            left: 0; /* From left for RTL */
            background-color: var(--white); /* Use theme variable */
            overflow-x: hidden;
            transition: 0.5s;
            padding-top: 60px;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
            display: flex; /* Use flex for internal layout */
            flex-direction: column;
            align-items: flex-end; /* Align items to the right */
            gap: 20px;
            padding-right: 25px; /* Padding inside the menu */
            box-sizing: border-box; /* Include padding in width calculation */
        }
        body.dark-mode .side-menu {
            background-color: var(--dark-bg);
        }

        .side-menu.open {
            width: 280px; /* Adjust as needed, not full screen */
            max-width: 80%; /* Don't cover entire screen */
        }

        .side-menu .close-btn {
            position: absolute;
            top: 20px;
            left: 25px; /* Position to the left for RTL */
            font-size: 35px;
            margin-left: 50px;
            color: var(--text-dark);
            cursor: pointer;
        }

        .side-menu ul {
            list-style: none;
            padding: 0;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: flex-end; /* Align menu items to the right */
        }

        .side-menu ul li {
            width: 100%;
            text-align: right; /* Text aligns right */
            margin-bottom: 15px;
        }

        .side-menu ul li a, .side-menu .login-btn-sidebar, .side-menu .theme-toggle-sidebar {
            padding: 10px 15px;
            text-decoration: none;
            font-size: 1.2em;
            color: var(--text-dark);
            display: block;
            transition: 0.3s;
            width: 100%;
            text-align: right;
            box-sizing: border-box; /* Include padding in width calculation */
        }

        .side-menu ul li a:hover, .side-menu .login-btn-sidebar:hover {
            background-color: var(--light-bg);
            color: var(--primary-color);
        }

        .hamburger-menu {
            font-size: 2em;
            cursor: pointer;
            color: var(--primary-color);
            display: none; /* Hidden by default, shown in media query */
        }

        /* Overlay for when side menu is open */
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1001;
            display: none; /* Hidden by default */
        }
        .overlay.active {
            display: block;
        }

        /* Body overflow when menu is open */
        body.no-scroll {
            overflow: hidden;
        }

        /* Responsive Design */
        @media (min-width: 769px) {
            header {
                position: sticky;
                top: 0;
            }
            .hamburger-menu {
                display: none; /* Hide hamburger on desktop */
            }
            .navbar, .login-btn, .theme-toggle {
                display: flex; /* Show these elements on desktop */
            }
            .side-menu, .overlay {
                display: none !important; /* Ensure side menu and overlay are hidden on desktop */
            }
        }

        @media (max-width: 768px) {
            header {
            /*    position: relative; /* Not sticky on mobile */
                box-shadow: none; /* Remove shadow if desired for mobile header */
                padding: 15px 20px; /* Adjust padding for mobile header */
            }
            header .container {
                flex-direction: row; /* Keep logo and hamburger in a row */
                justify-content: space-between;
                align-items: center;
            }
            .navbar, .login-btn, .theme-toggle {
                display: none; /* Hide these from the main header on mobile */
            }
            .hamburger-menu {
                display: block; /* Show hamburger on mobile */
            }
            .logo {
                margin-bottom: 0; /* Remove bottom margin for logo on mobile header */
            }
            .section-heading {
                font-size: 2.8em;
                margin-bottom: 40px;
            }
            #home h1 {
                font-size: 2.8em;
            }
            #home p {
                font-size: 1.1em;
            }
            .btn-primary, .btn-secondary {
                padding: 12px 30px;
                font-size: 1em;
                margin: 5px;
            }
            #services .service-grid, #our-projects .project-grid, #clients .clients-logo-grid {
                grid-template-columns: 1fr;
            }
            #about-us .content, #contact .contact-layout, #ceo-info .content {
                flex-direction: column-reverse; /* Stack elements for smaller screens */
            }
            #about-us .text-content, #about-us .image-content,
            #contact .contact-info-block, #contact .contact-form-block,
            #ceo-info .text-box, #ceo-info .image-box {
                width: 100%;
                padding: 30px;
            }
            #contact .map-container {
                height: 350px;
            }
            .modal-content {
                width: 95%;
                margin: 20px auto;
                padding: 30px;
            }
             .modal-content h2 {
                font-size: 2.2em;
            }
            .modal-body .project-category-modal {
                font-size: 1.6em;
            }
            .modal-body .projects-list-modal li {
                font-size: 1.05em;
            }
            #image-carousel {
                height: 250px; /* Adjust height for smaller mobiles */
            }
            /* Adjustments for #leaders section on phones */
            #leaders .container {
                flex-direction: column; /* Ensure vertical stacking */
                gap: 25px; /* Adjust gap */
            }
            #leaders .container > div {
                flex: 1 1 100%; /* Full width */
                padding: 15px; /* Reduce padding */
            }
            #leaders img {
                width: 150px; /* Smaller image size */
                height: 150px;
            }
            #leaders h3 {
                font-size: 1.5em; /* Smaller heading */
            }
            #leaders p {
                font-size: 0.95em; /* Smaller paragraph text */
            }
            #leaders .container > div:nth-child(2) { /* The separator */
                display: none; /* Hide separator on small screens */
            }
        }

        @media (max-width: 480px) {
            .section-heading {
                font-size: 2.2em;
            }
            #home h1 {
                font-size: 2.2em;
            }
            #home p {
                font-size: 0.95em;
            }
            .logo {
                font-size: 1.5em;
            }
            .navbar ul li {
                margin: 0 10px 8px 0;
                font-size: 0.9em;
            }
            .modal-content h2 {
                font-size: 1.8em;
                margin-bottom: 20px;
            }
            .modal-body .project-category-modal {
                font-size: 1.4em;
            }
            .modal-body .projects-list-modal li {
                font-size: 0.95em;
                padding-right: 30px;
            }
            #ceo-info .text-box h3 {
                font-size: 1.8em;
            }
            #image-carousel {
                height: 200px; /* Further adjust height for very small screens */
            }
        }

        
    </style>
</head>
<body>
    <header>
        <div class="container">
           <a href="#home" class="logo" style="text-decoration: none; color: inherit;">
  <div style="text-align: center; line-height: 1.2;">
    <span style="display: block; font-size: 26px; font-weight: bold; color: #0a4c34;">
      شركة إسناد المدن
    </span>
    <span style="display: block; font-size: 17.5px; color: #555;">
      للمقاولات المحدودة
    </span>
  </div>
</a>
            <!-- Hamburger menu icon for mobile -->
            <div class="hamburger-menu" onclick="openNav()">
                <i class="fas fa-bars"></i>
            </div>

            <!-- Main navigation for desktop -->
            <nav class="navbar">
                <ul>
                    <li><a href="#home" data-lang-key="home">الرئيسية</a></li>
                    <li><a href="#about-us" data-lang-key="about_us">نبذة عنا</a></li>
                    <li><a href="#goals" data-lang-key="goals">أهدافنا</a></li>
                    <li><a href="#vision" data-lang-key="vision">رؤيتنا</a></li>
                    <li><a href="#services" data-lang-key="services">خدماتنا</a></li>
                    <li><a href="#our-projects" data-lang-key="projects">مشاريعنا</a></li>
                    <li></li>
                    <li><a href="#clients" data-lang-key="clients">عملاؤنا</a></li>
                </ul>
            </nav>
            <a href="login.php" class="login-btn" data-lang-key="login_btn">تسجيل الدخول</a>
            <div class="theme-toggle">
                <label class="switch">
                    <input type="checkbox" id="checkbox">
                    <span class="slider round"></span>
                    <div class="slider-icons">
                        <i class="fas fa-moon"></i>
                        <i class="fas fa-sun"></i>
                    </div>
                </label>
            </div>
        </div>
    </header>

    <!-- Side Navigation Menu -->
    <div id="mySidenav" class="side-menu">
        <a href="javascript:void(0)" class="close-btn" onclick="closeNav()">×</a>
        <ul>
            <li><a href="#home" data-lang-key="home" onclick="closeNav()">الرئيسية</a></li>
            <li><a href="#about-us" data-lang-key="about_us" onclick="closeNav()">نبذة عنا</a></li>
            <li><a href="#goals" data-lang-key="goals" onclick="closeNav()">أهدافنا</a></li>
            <li><a href="#vision" data-lang-key="vision" onclick="closeNav()">رؤيتنا</a></li>
            <li><a href="#services" data-lang-key="services" onclick="closeNav()">خدماتنا</a></li>
            <li><a href="#our-projects" data-lang-key="projects" onclick="closeNav()">مشاريعنا</a></li>
            <li><a href="#clients" data-lang-key="clients" onclick="closeNav()">عملاؤنا</a></li>
            <li><a href="#contact" data-lang-key="contact" onclick="closeNav()">اتصل بنا</a></li>
        </ul>
        <a href="login.php" class="login-btn-sidebar" data-lang-key="login_btn" style="margin-top: 20px;">تسجيل الدخول</a>
        <div class="theme-toggle-sidebar" style="margin-top: 20px;">
            <label class="switch">
                <input type="checkbox" id="checkbox-sidebar">
                <span class="slider round"></span>
                <div class="slider-icons">
                    <i class="fas fa-moon"></i>
                    <i class="fas fa-sun"></i>
                </div>
            </label>
        </div>
    </div>

    <!-- Overlay for the side menu -->
    <div id="overlay" class="overlay" onclick="closeNav()"></div>

 <section id="image-carousel" class="carousel-container">
  <div class="carousel-images">
    <img src="images/news.jpg" alt="صورة توضيحية 1" class="active">
    <img src="images/login.jpg" alt="صورة توضيحية 2">
    <img src="images/hero.png" alt="صورة توضيحية 3">
  </div>

 
</section>

    

<section id="about-us" style="padding: 60px 0; background-color: #f5f5f5;">
  <div class="container" style="max-width: 1100px; margin: auto;">
    <h2 class="section-heading" style="text-align: center; margin-bottom: 40px;" data-lang-key="about_us_title">من نحن</h2>

    <!-- نبذة عنا -->
    <div class="about-section" style="margin-bottom: 50px;">
      <h3 style="text-align: center; color: #0a4c34; margin-bottom: 20px;">التزامنا بالجودة والابتكار</h3>
      <ul style="list-style: disc; padding-right: 30px; direction: rtl; color: #333;">
        <li style="margin-bottom: 10px;" data-lang-key="about_us_text_p1">
          كانت الشركة قبل التأسيس عبارة عن مجموعة مؤسسات متفرقة، لكل مؤسسة نشاطها الاقتصادي المستقل.
        </li>
        <li data-lang-key="about_us_text_p2">
          تم دمج هذه المؤسسات لتشكيل كيان اقتصادي موحد قادر على المنافسة بثبات ومواجهة تحديات السوق المحلي.
        </li>
      </ul>
      
    </div>

    <!-- أهدافنا -->
    <div class="about-section" style="margin-bottom: 50px;">
      <h3 style="text-align: center; color: #0a4c34; margin-bottom: 20px;" data-lang-key="our_goals_title">أهدافنا</h3>
      <ul style="list-style: disc; padding-right: 30px; direction: rtl; color: #333;">
        <li data-lang-key="goals_text">
          الحفاظ على ثقة عملائنا، وتحقيق الريادة في مجالاتنا عبر التطوير المستمر لأساليب التنفيذ والجودة.
        </li>
      </ul>
    </div>

    <!-- رؤيتنا -->
    <div class="about-section">
      <h3 style="text-align: center; color: #0a4c34; margin-bottom: 20px;" data-lang-key="our_vision_title">رؤيتنا</h3>
      <ul style="list-style: disc; padding-right: 30px; direction: rtl; color: #333;">
        <li data-lang-key="vision_text">
          الريادة في مجال المقاولات باستخدام أحدث التقنيات، وتحقيق أفضل معايير الجودة العالمية، مع ترك بصمة اقتصادية فعالة.
        </li>
      </ul>
    </div>
  </div>
</section>



    
   
   <section id="leaders" style="padding: 40px 0; background-color: #f9f9f9;">

  <!-- العنوان الرئيسي -->
  <div style="text-align: center; margin-bottom: 40px;">
    <h2 style="font-size: 28px; color:rgb(62, 133, 30); margin-bottom: 10px;">السادة المديرين</h2>
    <div style="width: 80px; height: 4px; background-color: #0a4c34; margin: 0 auto; border-radius: 2px;"></div>
  </div>

  <div class="container" style="display: flex; flex-wrap: wrap; gap: 20px; justify-content: space-between; align-items: center; position: relative;">
    
    <!-- بطاقة المدير العام -->
    <div style="flex: 1 1 45%; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); padding: 20px; text-align: center;">
      <img src="uploads/abokhalaf.jpg" alt="صورة المدير العام" style="width: 180px; height: 180px; border-radius: 50%; object-fit: cover; margin-bottom: 20px;">
      <h3 style="color: #0a4c34;">السيد / فواز بن خلف بن سالم الهرفي البلوي</h3>
      <p style="font-size: 16px; color: #0a4c34; margin-top: 10px;">
        المدير العام لشركة إسناد المدن، يقود العمل الإداري والتوجيهي في مختلف قطاعات الشركة.
      </p>
      <p style="font-size: 16px; color: #0a4c34;">
        يتمتع برؤية استراتيجية تركز على تطوير الأداء وتعزيز جودة المشاريع.
      </p>
    </div>

    <!-- فاصل أنيق بين البطاقتين -->
    <div style="width: 2px; background-color:rgb(85, 138, 118); height: 80%; align-self: center;"></div>

    <!-- بطاقة المدير التنفيذي -->
    <div style="flex: 1 1 45%; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); padding: 20px; text-align: center;">
      <img src="images/semary.jpg" alt="صورة المدير التنفيذي" style="width: 180px; height: 180px; border-radius: 50%; object-fit: cover; margin-bottom: 20px;">
      <h3 style="color: #0a4c34;">المهندس / محمد عبدالحليم محمد علي السمري</h3>
      <p style="font-size: 16px; color: #0a4c34; margin-top: 10px;">
        مدير المشاريع لشركة إسناد المدن، يشرف على تنفيذ المشاريع وتطوير العمليات التشغيلية.
      </p>
      <p style="font-size: 16px; color: #0a4c34;">
        يساهم بخبرته في تحقيق الجودة والتوسع المستدام في أعمال الشركة.
      </p>
    </div>

  </div>
</section>



    <section id="services">
        <div class="container">
            <h2 class="section-heading" data-lang-key="our_services_title">خدماتنا</h2>
            <div class="service-grid">
                <div class="service-item">
                    <i class="fas fa-hard-hat"></i> <h3 data-lang-key="service1_title">أعمال البناء والتشييد</h3>
                    <p data-lang-key="service1_desc">بناء وإنشاء المباني السكنية والتجارية والصناعية بأعلى معايير الجودة والتصاميم الحديثة.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-paint-roller"></i> <h3 data-lang-key="service2_title">أعمال الصيانة والترميم</h3>
                    <p data-lang-key="service2_desc">صيانة وترميم المباني القديمة وتجديدها بأحدث التقنيات والمواد لضمان طول العمر.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-route"></i> <h3 data-lang-key="service3_title">البنية التحتية</h3>
                    <p data-lang-key="service3_desc">مشاريع الطرق، الجسور، شبكات المياه والصرف الصحي، وأعمال تطوير البنية التحتية المتكاملة.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-tasks"></i> <h3 data-lang-key="service4_title">إدارة المشاريع</h3>
                    <p data-lang-key="service4_desc">إدارة المشاريع بكفاءة من التخطيط وحتى التسليم، مع ضمان الجودة والالتزام بالمواعيد والميزانية.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-drafting-compass"></i> <h3 data-lang-key="service5_title">التصميم والتخطيط</h3>
                    <p data-lang-key="service5_desc">خدمات التصميم المعماري والإنشائي المبتكر، والتخطيط العمراني الذي يلبي أعلى المعايير الفنية.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-city"></i> <h3 data-lang-key="service6_title">أعمال المقاولات العامة</h3>
                    <p data-lang-key="service6_desc">تنفيذ جميع أنواع أعمال المقاولات العامة والمتخصصة، من الأساسات وحتى التشطيبات النهائية.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-water"></i>
                    <h3 data-lang-key="service7_title">شبكات المياه والصرف الصحي</h3>
                    <p data-lang-key="service7_desc">توصيل وإنشاء وصيانة شبكات المياه والصرف الصحي بكفاءة ووفقًا للمعايير البيئية والصحية.</p>
                </div>
                <div class="service-item">
                    <i class="fas fa-oil-can"></i> <h3 data-lang-key="service8_title">شبكات الوقود</h3>
                    <p data-lang-key="service8_desc">إنشاء وتجهيز شبكات ومحطات الوقود وفق المعايير العالمية للسلامة والجودة، مع حلول تخزين آمنة.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="our-projects">
        <div class="container">
            <h2 class="section-heading" data-lang-key="our_projects_heading">مشاريعنا البارزة</h2>
            <p data-lang-key="our_projects_description">لقد أنجزنا العديد من المشاريع الناجحة التي تعكس خبرتنا والتزامنا بالجودة والتميز في التنفيذ.</p>
            <div class="project-grid">
                <div class="project-card">
                    <img src="images/light.jpg" alt="مشروع صيانة شوارع تبوك">
                    <div class="project-content">
                        <h3 data-lang-key="featured_project_1_title">صيانة شوارع وأرصفة وإنارة تبوك</h3>
                        <p data-lang-key="featured_project_1_desc">مشروع متكامل لصيانة وتطوير البنية التحتية للشوارع والأرصفة وشبكات الإنارة في منطقة تبوك، مما يساهم في تحسين جودة الحياة وسلامة الطرق.</p>
                    </div>
                </div>
                <div class="project-card">
                    <img src="images/qliba.jpg" alt="مشروع سفلتة القليبة">
                    <div class="project-content">
                        <h3 data-lang-key="featured_project_2_title">سفلتة مخططات المنح ببلدية القليبة</h3>
                        <p data-lang-key="featured_project_2_desc">تنفيذ أعمال سفلتة وتطوير لمخططات المنح الجديدة ببلدية القليبة، بهدف توفير طرق حديثة وممهدة للمواطنين وتسهيل الوصول للمناطق السكنية.</p>
                    </div>
                </div>
                <div class="project-card">
                    <img src="images/mostada.jpg" alt="مشروع مستودع التعليم">
                    <div class="project-content">
                        <h3 data-lang-key="featured_project_3_title">إنشاء مستودع مركزي لإدارة التعليم بتبوك</h3>
                        <p data-lang-key="featured_project_3_desc">مشروع بناء مستودع مركزي متكامل لإدارة التربية والتعليم بتبوك، مصمم بأحدث المعايير لتوفير بيئة تخزين آمنة وفعالة للمستلزمات التعليمية.</p>
                    </div>
                </div>
                <div class="project-card">
                    <img src="images/army.jpg" alt="مشروع المدينة العسكرية">
                    <div class="project-content">
                        <h3 data-lang-key="featured_project_4_title">سفلتة وإعادة سفلتة المدينة العسكرية بتبوك</h3>
                        <p data-lang-key="featured_project_4_desc">أعمال واسعة النطاق لسفلتة وإعادة تأهيل الطرق الداخلية بمواقع مختلفة ضمن مدينة الملك عبد العزيز العسكرية بتبوك، لضمان جودة الطرق وكفاءة الحركة المرورية.</p>
                    </div>
                </div>
            </div>
            <button class="btn-primary more-projects-btn" id="openProjectsModalBtn" data-lang-key="view_all_projects">عرض جميع المشاريع</button>
        </div>
    </section>

    <section id="clients">
        <div class="container">
            <h2 class="section-heading" data-lang-key="our_clients_title">عملاؤنا</h2>
            <p data-lang-key="our_clients_description">نفخر بالعمل مع نخبة من المؤسسات الحكومية والشركات الخاصة الرائدة:</p>
            <div class="clients-logo-grid">
                <div class="client-logo-item">
                     <img src="images/amana.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client1">أمانة منطقة تبوك</p>
                </div>
                <div class="client-logo-item">
                     <img src="images/qlibas.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client2">بلدية القليبة</p>
            </div>
                <div class="client-logo-item">
                     <img src="images/education.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client3">إدارة التربية والتعليم بتبوك</p>
                </div>
                <div class="client-logo-item">
                     <img src="images/SaudiMinistry.png" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client4">وزارة الدفاع</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/water.png" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client5">المديرية العامة للمياه بتبوك</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/travel.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client6">هيئة السياحة والتراث الوطني</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/china.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client7">CHINA RAILWAY 18TH BUREAU</p>
                
                </div>
                <div class="client-logo-item">
                      <img src="images/afrida.jpg" alt="أمانة منطقة تبوك">
                <p data-lang-key="client8">شركة افريدا السعودية</p>
                 </div>
                <div class="client-logo-item">
                      <img src="images/rak.png" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client9">شركة راك السعودية</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/mota.png" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client10">الشركة المتقدمة</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/qotaib.png" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client11">شركة سعد المبطي</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/topa.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client12">شركة القمم</p>
                </div>

                <div class="client-logo-item">
                  <img src="images/astra.png" alt="أمانة منطقة تبوك">
                <p data-lang-key="client13">شركة استرا</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/tamin.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client14">شركة تامبني</p>
                </div>
                <div class="client-logo-item">
                      <img src="images/tamis.jpg" alt="أمانة منطقة تبوك">
                    <p data-lang-key="client15">شركة الطريس السعودية</p>
                </div>
            </div>
        </div>
    </section>

    <section id="contact">
        <div class="container">
            <h2 class="section-heading" data-lang-key="contact_us_heading">تواصل معنا</h2>
            <div class="contact-layout">
                <div class="contact-form-block">
                    <h3>أرسل لنا رسالة</h3>
                    <form id="contactForm" action="send_email.php" method="POST">
                        <div class="form-group">
                            <label for="name" data-lang-key="contact_name_label">الاسم الكامل:</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="email" data-lang-key="contact_email_label">البريد الإلكتروني:</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="subject" data-lang-key="contact_subject_label">الموضوع:</label>
                            <input type="text" id="subject" name="subject">
                        </div>
                        <div class="form-group">
                            <label for="message" data-lang-key="contact_message_label">رسالتك:</label>
                            <textarea id="message" name="message" rows="6" required></textarea>
                        </div>
                        <button type="submit" class="btn-submit" data-lang-key="send_message_btn">إرسال الرسالة</button>
                    </form>
                    <div id="formStatusMessage" class="form-status-message"></div>
                </div>
                <div class="contact-info-block">
                    <h3>معلومات الاتصال</h3>
                    <div class="contact-info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <p data-lang-key="contact_address">المدينة المنورة، المملكة العربية السعودية</p>
                    </div>
                    <div class="contact-info-item">
                        <i class="fas fa-phone"></i>
                        <p data-lang-key="contact_phone">+966 50 123 4567</p>
                    </div>
                    <div class="contact-info-item">
                        <i class="fas fa-envelope"></i>
                        <p data-lang-key="contact_email">info@eamco.com</p>
                    </div>
                   
                </div>
            </div>
            <div class="map-container">
               <iframe 
      src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d219.22645641754917!2d36.5900352936625!3d28.46076980850794!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sar!2ssa!4v1753181806072!5m2!1sar!2ssa" 
      width="100%" 
      height="400" 
      style="border:0; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.2);" 
      allowfullscreen="" 
      loading="lazy" 
      referrerpolicy="no-referrer-when-downgrade">
    </iframe> </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p data-lang-key="footer_copyright">© 2025 شركة إسناد المدن للمقاولات. جميع الحقوق محفوظة.</p>
          
        </div>
    </footer>

    <div id="projectsModal" class="modal">
        <div class="modal-content">
            <span class="close-button">×</span>
            <h2 data-lang-key="projects_modal_title">جميع مشاريعنا</h2>
            <div class="modal-body">
                <h3 class="project-category-modal">1- مشاريع أمانة منطقة تبوك</h3>
                <ul class="projects-list-modal">
                    <li>مشروع صيانة الشوارع والأرصفة والإنارة (صيانة وتشغيل أعمدة الإنارة بتبوك المنطقة الأولى)</li>
                    <li>مشروع سفلتة طرق وربط القرى للأمانة والبلديات والقرى التابعة لها المتمثل في تنفيذ الطريق الرابط بني المعظم والقليبة</li>
                    <li>مشروع سفلتة وربط القرى للأمانة والبلديات والقرى التابعة لها (مشروع رصف ساحات المساجد)</li>
                    <li>مشروع سفلتة وربط القرى للأمانة والبلديات والقرى التابعة لها (مشروع قشط وأسفلت)</li>
                    <li>مشروع إنشاء سكن لعامل النظافة أمانة منطقة تبوك للوقاية من فيروس كورونا</li>
                </ul>

                <h3 class="project-category-modal">2- مشاريع بلدية القليبة – أمانة منطقة تبوك</h3>
                <ul class="projects-list-modal">
                    <li>مشروع سفلتة وأرصفة وإنارة ببلدية القليبة</li>
                    <li>مشروع سفلتة مخططات المنح</li>
                    <li>مشروع تنفيذ خرسانة إسفلتية بلدية القليبة</li>
                </ul>

                <h3 class="project-category-modal">3- مشاريع إدارة التربية والتعليم بتبوك</h3>
                <ul class="projects-list-modal">
                    <li>مشروع إنشاء مستودع مركزي بتبوك</li>
                    <li>مشروع ترميم الابتدائية الخامسة بتبوك</li>
                    <li>مشروع تأهيل مدرسة المويلح بتبوك</li>
                    <li>مشروع تأهيل مدرسة نعمى بتبوك</li>
                    <li>مشروع صيانة عدة أبنية تعليمية بتبوك</li>
                    <li>عملية صيانة مبنى مدرسة ابتدائية الواحد والأربعون بنات بمنطقة تبوك</li>
                    <li>عملية صيانة الأعمال المدنية والكهربائية لعدد من الأبنية التعليمية بمنطقة تبوك</li>
                    <li>عملية صيانة مدرسة علي بن أبي طالب بنين</li>
                    <li>عملية صيانة وتعديل الموقع العام لمستودع إدارة التعليم</li>
                    <li>عملية صيانة مدرسة الزبير بن العوام بنين بمنطقة تبوك</li>
                    <li>عملية صيانة مدرسة أنس بن مالك</li>
                    <li>عملية صيانة مدرسة كعب بن زيد</li>
                    <li>عملية صيانة مدرسة أحمد بن حنبل</li>
                    <li>عملية صيانة عدد من الغرف الجاهزة بمحافظة أملج بمنطقة تبوك</li>
                    <li>عملية صيانة طارئة لمدرسة العنبجة بنين بمحافظة أملج بمنطقة تبوك</li>
                    <li>سفلتة مداخل مدارس عدد من الأبنية التعليمية بنات بمنطقة تبوك</li>
                    <li>صيانة مدرسة ابتدائية الإدريسي بنين بمنطقة تبوك</li>
                    <li>عملية صيانة مدرسة ابتدائية الخالدية بتبوك</li>
                    <li>مشروع صيانة عدد من المباني المدرسية بمنطقة تبوك</li>
                    <li>صيانة وإصلاح وتشغيل المباني الإدارية بإدارة التعليم بمحافظة العلا</li>
                </ul>

                <h3 class="project-category-modal">4- مشاريع وزارة الدفاع - إدارة المدينة العسكرية للتشغيل والصيانة - تبوك</h3>
                <ul class="projects-list-modal">
                    <li>أعمال سفلتة وإعادة سفلتة بمواقع مختلفة لإدارة مدينة الملك عبد العزيز العسكرية بتبوك</li>
                    <li>مشروع توريد أسفلت جاهز لزوم مواقع متعددة بمدينة الملك عبد العزيز العسكرية بتبوك</li>
                    <li>مشروع تجهيز وتنفيذ أعمال سور تحصين مجموعة الإسناد الهندسي بالشاملية الغربية بتبوك</li>
                    <li>مشروع تنفيذ توصيلات صرف صحي منزلية بتبوك مرحلة أولى</li>
                </ul>

                <h3 class="project-category-modal">5- مشاريع المديرية العامة للمياه بمنطقة تبوك</h3>
                <ul class="projects-list-modal">
                    <li>مشروع تنفيذ المدخل الرئيسي لمتحف تبوك الإقليمي (بالتعاون مع الهيئة العامة للسياحة والتراث الوطني)</li>
                    <li>مشروع إنشاء شبكات الصرف الصحي بمنطقة تبوك المرحلة الخامسة والمرحلة السابعة والمرحلة التاسعة</li>
                </ul>

                <h3 class="project-category-modal">6- مشاريع الهيئة العامة للسياحة والتراث الوطني</h3>
                <ul class="projects-list-modal">
                    <li>مشروع تحسين وتطوير وتشغيل مرمى النفايات الجديد</li>
                </ul>

                <h3 class="project-category-modal">7- مشاريع شركات أخرى / مقاولات من الباطن</h3>
                <ul class="projects-list-modal">
                    <li>مشروع تطوير المنطقة الصناعية (مستودعات تبوك) - تنفيذ الطبقات الإسفلتية</li>
                    <li>مشروع CHINA RAILWAY 18TH BUREAU GROUP CO. - تنفيذ الطبقات الإسفلتية</li>
                    <li>مشروع إنشاء جسر تقاطع طريق أبو بكر الصديق مع طريق الملك عبد الله - تنفيذ الطبقات الإسفلتية</li>
                    <li>مشروع إسكان تبوك - تنفيذ الطبقات الإسفلتية</li>
                    <li>مشروع أخطار السيول (متعددة) - تنفيذ الطبقات الإسفلتية</li>
                    <li>مقاولة شركة افريدا السعودية - أمانة منطقة تبوك</li>
                    <li>مقاولة شركة راك السعودية - أمانة منطقة تبوك</li>
                    <li>مقاولة الشركة المتقدمة - أمانة منطقة تبوك</li>
                    <li>مقاولة شركة سعد المبطي / وزارة الإسكان</li>
                    <li>مقاولة شركة سعد المبطي / أمانة منطقة تبوك</li>
                    <li>مقاولة شركة القمم / أمانة منطقة تبوك</li>
                    <li>مقاولة شركة استرا / أمانة منطقة تبوك</li>
                    <li>مقاولة شركة تامبني / أمانة منطقة تبوك</li>
                    <li>مقاولة شركة الطريس السعودية / المديرية العامة للمياه بتبوك</li>
                </ul>

            </div>
        </div>
    </div>

    <script>
      // تعريف دالتي openNav و closeNav في النطاق العام
      window.openNav = function() {
          const sideNav = document.getElementById("mySidenav");
          const overlay = document.getElementById("overlay");
          sideNav.style.width = "280px"; // Adjust width as needed
          overlay.classList.add('active');
          document.body.classList.add('no-scroll');
      }

      window.closeNav = function() {
          const sideNav = document.getElementById("mySidenav");
          const overlay = document.getElementById("overlay");
          sideNav.style.width = "0";
          overlay.classList.remove('active');
          document.body.classList.remove('no-scroll');
      }

      document.addEventListener('DOMContentLoaded', function() {
  // تعريف متغير translations مرة واحدة فقط ويحتوي على اللغتين معاً
  const translations = {
    ar: {
      home: 'الرئيسية',
      about_us: 'نبذة عنا',
      goals: 'أهدافنا',
      vision: 'رؤيتنا',
      mission: 'رسالتنا',
      values: 'قيمنا',
      services: 'خدماتنا',
      projects: 'مشاريعنا',
      clients: 'عملاؤنا',
      contact: 'اتصل بنا',
      login_btn: 'تسجيل الدخول',
      hero_title: 'شريكك الموثوق في عالم المقاولات',
      hero_description: 'نحن نقدم حلولًا مبتكرة ومستدامة لمشاريع البنية التحتية والإنشاءات، ملتزمون بالجودة والتميز.',
      explore_projects_btn: 'اكتشف مشاريعنا',
      contact_us_btn: 'تواصل معنا',
      about_us_title: 'نبذة عنا',
      about_us_text_p1: 'كانت الشركة قبل التأسيس عبارة عن مجموعة مؤسسات متفرقة...',
      about_us_text_p2: 'وتماشياً مع ما حدث مؤخراً في العالم الاقتصادي...',
      our_goals_title: 'أهدافنا',
      goals_text: 'الحفاظ على ما حققناه من نجاح وثقة عملائنا...',
      our_vision_title: 'رؤيتنا',
      vision_text: 'الريادة في مجال المقاولات العامة...',
      our_mission_title: 'رسالتنا',
      mission_text: 'تقديم أفضل الخدمات والحلول المبتكرة...',
      our_values_title: 'قيمنا',
      values_list: `<li>المصداقية والشفافية في كافة تعاملاتنا.</li>
                    <li>الالتزام بالجودة في جميع مراحل العمل.</li>
                    <li>الابتكار والتطوير المستمر لخدماتنا.</li>
                    <li>العميل أولاً: تحقيق رضا العملاء أولوية قصوى.</li>
                    <li>المسؤولية الاجتماعية: المساهمة في تنمية المجتمع.</li>`,
      ceo_info_title: 'كلمة المدير العام',
      ceo_statement_p1: 'أرحب بكم في شركة إسناد المدن للمقاولات...',
      ceo_statement_p2: 'منذ تأسيس الشركة، كان هدفنا الأسمى...',
      ceo_statement_p3: 'عملنا جاهدين لبناء فريق متكامل من المهندسين...',
      ceo_statement_p4: 'نتطلع إلى المستقبل بثقة وتفاؤل...',
      our_services_title: 'خدماتنا',
      service1_title: 'أعمال البناء والتشييد',
      service1_desc: 'بناء وإنشاء المباني السكنية والتجارية والصناعية...',
      service2_title: 'أعمال الصيانة والترميم',
      service2_desc: 'صيانة وترميم المباني القديمة وتجديدها بأحدث التقنيات...',
      service3_title: 'البنية التحتية',
      service3_desc: 'مشاريع الطرق والجسور وشبكات المياه والصرف الصحي...',
      service4_title: 'إدارة المشاريع',
      service4_desc: 'إدارة المشاريع بكفاءة من التخطيط وحتى التسليم...',
      service5_title: 'التصميم والتخطيط',
      service5_desc: 'خدمات التصميم المعماري والإنشائي والتخطيط العمراني...',
      service6_title: 'أعمال المقاولات العامة',
      service6_desc: 'تنفيذ كافة أنواع أعمال المقاولات من الأساسات حتى التشطيبات...',
      service7_title: 'شبكات المياه والصرف الصحي',
      service7_desc: 'توصيل وإنشاء وصيانة شبكات المياه والصرف الصحي وفق المعايير...',
      service8_title: 'شبكات الوقود',
      service8_desc: 'إنشاء وتجهيز شبكات ومحطات الوقود وفق المعايير العالمية...',
      our_projects_heading: 'مشاريعنا البارزة',
      our_projects_description: 'لقد أنجزنا العديد من المشاريع الناجحة التي تعكس خبرتنا...',
      featured_project_1_title: 'صيانة شوارع وأرصفة وإنارة تبوك',
      featured_project_1_desc: 'مشروع متكامل لصيانة وتطوير البنية التحتية في منطقة تبوك...',
      featured_project_2_title: 'سفلتة مخططات المنح ببلدية القليبة',
      featured_project_2_desc: 'تنفيذ أعمال سفلتة وتطوير لمخططات المنح الجديدة...',
      featured_project_3_title: 'إنشاء مستودع مركزي لإدارة التعليم بتبوك',
      featured_project_3_desc: 'مشروع بناء مستودع مركزي متكامل لإدارة التربية والتعليم بتبوك...',
      featured_project_4_title: 'سفلتة وإعادة سفلتة المدينة العسكرية بتبوك',
      featured_project_4_desc: 'أعمال سفلتة وإعادة تأهيل الطرق الداخلية في المدينة العسكرية...',
      view_all_projects: 'عرض جميع المشاريع',
      our_clients_title: 'عملاؤنا',
      our_clients_description: 'نفخر بالعمل مع نخبة من المؤسسات الحكومية والشركات الخاصة...',
      client1: 'أمانة منطقة تبوك',
      client2: 'بلدية القليبة',
      client3: 'إدارة التربية والتعليم بتبوك',
      client4: 'وزارة الدفاع',
      client5: 'المديرية العامة للمياه بتبوك',
      client6: 'هيئة السياحة والتراث الوطني',
      client7: 'CHINA RAILWAY 18TH BUREAU',
      client8: 'شركة افريدا السعودية',
      client9: 'شركة راك السعودية',
      client10: 'الشركة المتقدمة',
      client11: 'شركة سعد المبطي',
      client12: 'شركة القمم',
      client13: 'شركة استرا',
      client14: 'شركة تامبني',
      client15: 'شركة الطريس السعودية',
      contact_us_heading: 'تواصل معنا',
      contact_name_label: 'الاسم الكامل:',
      contact_email_label: 'البريد الإلكتروني:',
      contact_subject_label: 'الموضوع:',
      contact_message_label: 'رسالتك:',
      send_message_btn: 'إرسال الرسالة',
      contact_address: 'المملكة العربية السعودية، تبوك',
      contact_phone: '+3550019279',
      contact_email: 'Esnadcompany77@gmail.com',
      footer_copyright: '© 2024 شركة إسناد المدن للمقاولات. جميع الحقوق محفوظة.',
      projects_modal_title: 'جميع مشاريعنا',
    },
    en: {
      home: 'Home',
      about_us: 'About Us',
      goals: 'Our Goals',
      vision: 'Our Vision',
      mission: 'Our Mission',
      values: 'Our Values',
      services: 'Our Services',
      projects: 'Our Projects',
      clients: 'Our Clients',
      contact: 'Contact Us',
      login_btn: 'Login',
      hero_title: 'Your Trusted Partner in Contracting',
      hero_description: 'We provide innovative and sustainable solutions for infrastructure and construction projects, committed to quality and excellence.',
      explore_projects_btn: 'Explore Our Projects',
      contact_us_btn: 'Contact Us',
      about_us_title: 'About Us',
      about_us_text_p1: 'Before its establishment, the company was a group of disparate entities, each with its independent economic activity, including general contracting and construction, commercial activities, and industrial activities.',
      about_us_text_p2: 'In line with recent developments in the global economy, such as the merger of major companies to create a strong, developing economic bloc, the owner of these entities saw that, based on this modern economic thinking, merging these diverse economic entities into a new legal form would represent a unified economic bloc capable of keeping pace with the current system of economic blocs. This new economic framework will bring together diverse expertise within this entity, driving the wheel of various activities steadily and supporting its entrenchment in the local market to face competing companies in these fields.',
      our_goals_title: 'Our Goals',
      goals_text: 'To maintain the success and customer trust we have achieved, by the grace of God, and to strive and persevere to achieve leadership in our fields by keeping pace with developments in quality standards and execution methods.',
      our_vision_title: 'Our Vision',
      vision_text: 'Leadership in general contracting through the use of the latest technologies and modern execution methods, achieving the highest global quality standards, and making an impact in the economic field.',
      our_mission_title: 'Our Mission',
      mission_text: 'To provide the best innovative services and solutions in general contracting that exceed our clients\' expectations, contribute to building sustainable infrastructure, and achieve economic growth for the nation and investors.',
      our_values_title: 'Our Values',
      values_list: `<li>Credibility and transparency in all our dealings.</li>
                    <li>Commitment to quality in all stages of work.</li>
                    <li>Continuous innovation and development of our services.</li>
                    <li>Customer first: Achieving customer satisfaction is a top priority.</li>
                    <li>Social responsibility: Contributing to community development.</li>`,
      ceo_info_title: 'General Manager\'s Word',
      ceo_statement_p1: 'I am pleased to welcome you to Esnad Al Modon Contracting Company, which we are proud of for its rich journey of achievements and excellence in the contracting sector in the Kingdom of Saudi Arabia.',
      ceo_statement_p2: 'Since the company\'s establishment, our supreme goal has been to provide high-quality contracting services that exceed our clients\' expectations, while adhering to the highest standards of safety, innovation, and sustainability. We believe that true success lies in building strong relationships based on trust and credibility with our partners and clients, and that investing in human capabilities and modern technologies is a fundamental pillar for our continuous growth.',
      ceo_statement_p3: 'We have worked hard to build an integrated team of engineers, technicians, and administrators, who possess the necessary experience and efficiency to execute large and complex projects efficiently and effectively. We are committed to contributing to the achievement of Saudi Vision 2030 through our projects that support infrastructure and urban development.',
      ceo_statement_p4: 'We look forward to the future with confidence and optimism, and we promise to continue innovating and developing to provide the best solutions that meet the changing needs of the labor market, and to effectively contribute to building a bright future for our beloved nation.',
      our_services_title: 'Our Services',
      service1_title: 'Construction Works',
      service1_desc: 'Building and constructing residential, commercial, and industrial buildings with the highest quality standards and modern designs.',
      service2_title: 'Maintenance and Renovation Works',
      service2_desc: 'Maintenance and renovation of old buildings and modernizing them with the latest techniques and materials to ensure longevity.',
      service3_title: 'Infrastructure',
      service3_desc: 'Roads, bridges, water, and sewage network projects, and integrated infrastructure development works.',
      service4_title: 'Project Management',
      service4_desc: 'Efficient project management from planning to delivery, ensuring quality, adherence to deadlines, and budget control.',
      service5_title: 'Design and Planning',
      service5_desc: 'Innovative architectural and structural design services, and urban planning that meets the highest technical standards.',
      service6_title: 'General Contracting Works',
      service6_desc: 'Execution of all types of general and specialized contracting works, from foundations to final finishes.',
      service7_title: 'Water and Sewage Networks',
      service7_desc: 'Connection, construction, and maintenance of water and sewage networks efficiently and according to environmental and health standards.',
      service8_title: 'Fuel Networks',
      service8_desc: 'Construction and equipping of fuel networks and stations according to international safety and quality standards, with secure storage solutions.',
      our_projects_heading: 'Our Featured Projects',
      our_projects_description: 'We have successfully completed many projects that reflect our expertise and commitment to quality and excellence in execution.',
      featured_project_1_title: 'Tabuk Streets, Pavements & Lighting Maintenance',
      featured_project_1_desc: 'An integrated project for the maintenance and development of street infrastructure, pavements, and lighting networks in the Tabuk region, contributing to improved quality of life and road safety.',
      featured_project_2_title: 'Al-Qulailah Municipality Grant Land Asphalting',
      featured_project_2_desc: 'Execution of asphalting and development works for new grant lands in Al-Qulailah Municipality, aiming to provide modern and paved roads for citizens and facilitate access to residential areas.',
      featured_project_3_title: 'Central Warehouse Construction for Tabuk Education Department',
      featured_project_3_desc: 'A project to build an integrated central warehouse for the Tabuk Education Department, designed with the latest standards to provide a safe and efficient storage environment for educational supplies.',
      featured_project_4_title: 'Asphalting and Re-asphalting of Tabuk Military City',
      featured_project_4_desc: 'Extensive asphalting and rehabilitation works for internal roads at various locations within King Abdulaziz Military City in Tabuk, ensuring road quality and traffic flow efficiency.',
      view_all_projects: 'View All Projects',
      our_clients_title: 'Our Clients',
      our_clients_description: 'We are proud to work with a selection of leading government institutions and private companies:',
      client1: 'Tabuk Region Municipality',
      client2: 'Al-Qulailah Municipality',
      client3: 'Tabuk Education Department',
      client4: 'Ministry of Defense',
      client5: 'General Directorate of Water in Tabuk',
      client6: 'Tourism & National Heritage Authority',
      client7: 'CHINA RAILWAY 18TH BUREAU',
      client8: 'Afriqa Saudi Company',
      client9: 'RAK Saudi Company',
      client10: 'Al-Motaqaddimah Company',
      client11: 'Saad Al-Mabti Company',
      client12: 'Al-Qimam Company',
      client13: 'Astra Company',
      client14: 'Tambini Company',
      client15: 'Al-Turais Saudi Company',
      contact_us_heading: 'Contact Us',
      contact_name_label: 'Full Name:',
      contact_email_label: 'Email Address:',
      contact_subject_label: 'Subject:',
      contact_message_label: 'Your Message:',
      send_message_btn: 'Send Message',
      contact_address: 'Madinah, Saudi Arabia',
      contact_phone: '+966 50 123 4567',
      contact_email: 'info@eamco.com',
      contact_hours: 'Sunday - Thursday: 9:00 AM - 5:00 PM',
      footer_copyright: '© 2024 Esnad Al Modon Contracting Co. All rights reserved.',
      projects_modal_title: 'All Our Projects',
    }
  };

  // هنا يمكنك استخدام translations حسب اللغة المطلوبة
  // مثال: عرض كلمة "home" باللغة العربية أو الإنجليزية
  // console.log(translations.ar.home);



            function setLanguage(lang) {
                document.documentElement.setAttribute('lang', lang);
                document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');

                const textElements = document.querySelectorAll('[data-lang-key]');
                textElements.forEach(element => {
                    const key = element.getAttribute('data-lang-key');
                    if (translations[lang] && translations[lang][key]) {
                        if (key.includes('_list')) {
                            element.innerHTML = translations[lang][key];
                        } else {
                            element.textContent = translations[lang][key];
                        }
                    }
                });
            }

            // Set initial language based on browser preference, default to Arabic
            const userLang = navigator.language.startsWith('ar') ? 'ar' : 'ar'; // Set default to Arabic
            setLanguage(userLang);

            // Theme Toggle functionality
            const themeToggle = document.getElementById('checkbox');
            const body = document.body;
            const themeToggleSidebar = document.getElementById('checkbox-sidebar'); // Get sidebar checkbox

            function applyTheme(theme) {
                if (theme === 'dark') {
                    body.classList.add('dark-mode');
                    themeToggle.checked = true;
                    if (themeToggleSidebar) themeToggleSidebar.checked = true; // Sync sidebar checkbox
                } else {
                    body.classList.remove('dark-mode');
                    themeToggle.checked = false;
                    if (themeToggleSidebar) themeToggleSidebar.checked = false; // Sync sidebar checkbox
                }
            }

            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) {
                applyTheme(savedTheme);
            } else {
                if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    applyTheme('dark');
                    localStorage.setItem('theme', 'dark');
                } else {
                    applyTheme('light');
                    localStorage.setItem('theme', 'light');
                }
            }

            themeToggle.addEventListener('change', () => {
                if (themeToggle.checked) {
                    applyTheme('dark');
                    localStorage.setItem('theme', 'dark');
                } else {
                    applyTheme('light');
                    localStorage.setItem('theme', 'light');
                }
            });

            // Add event listener for sidebar theme toggle
            if (themeToggleSidebar) {
                themeToggleSidebar.addEventListener('change', () => {
                    if (themeToggleSidebar.checked) {
                        applyTheme('dark');
                        localStorage.setItem('theme', 'dark');
                    } else {
                        applyTheme('light');
                        localStorage.setItem('theme', 'light');
                    }
                });
            }


            // Contact Form Submission (unchanged from previous version, assumes send_email.php exists)
            const contactForm = document.getElementById('contactForm');
            const formStatusMessage = document.getElementById('formStatusMessage');

            if (contactForm) { // Check if contactForm exists before adding event listener
                contactForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const formData = new FormData(this);

                    fetch('send_email.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (!response.ok) {
                                return response.json().then(errorData => {
                                    throw new Error(errorData.message || 'Server error occurred.');
                                }).catch(() => {
                                    throw new Error('An unexpected server error occurred.');
                                });
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (formStatusMessage) {
                                if (data.status === 'success') {
                                    formStatusMessage.textContent = data.message;
                                    formStatusMessage.className = 'form-status-message alert-success';
                                    contactForm.reset();
                                } else {
                                    formStatusMessage.textContent = data.message || 'An unknown error occurred.';
                                    formStatusMessage.className = 'form-status-message alert-danger';
                                }
                                formStatusMessage.style.display = 'block';
                            }
                        })
                        .catch(error => {
                            console.error('Fetch error:', error);
                            if (formStatusMessage) {
                                formStatusMessage.textContent = error.message || 'Network or server error.';
                                formStatusMessage.className = 'form-status-message alert-danger';
                                formStatusMessage.style.display = 'block';
                            }
                        });
                });
            }

            // Modal functionality for All

             // Modal functionality for All Projects
            const projectsModal = document.getElementById('projectsModal');
            const closeButton = projectsModal.querySelector('.close-button');
            const openProjectsModalBtn = document.getElementById('openProjectsModalBtn');

            function openProjectsModal() {
                projectsModal.style.display = 'block';
                document.body.style.overflow = 'hidden'; // Prevent background scroll
            }

            function closeProjectsModal() {
                projectsModal.style.display = 'none';
                document.body.style.overflow = ''; // Restore scroll
            }

            if (openProjectsModalBtn) {
                openProjectsModalBtn.addEventListener('click', openProjectsModal);
            }

            if (closeButton) {
                closeButton.addEventListener('click', closeProjectsModal);
            }

            window.addEventListener('click', function(event) {
                if (event.target === projectsModal) {
                    closeProjectsModal();
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && projectsModal.style.display === 'block') {
                    closeProjectsModal();
                }
            });

            // Image Carousel (News Slider) functionality
            const carousel = document.getElementById('image-carousel');
            if (carousel) {
                const images = carousel.querySelectorAll('img');
                let currentIndex = 0;

                function showNextImage() {
                    images[currentIndex].classList.remove('active');
                    currentIndex = (currentIndex + 1) % images.length;
                    images[currentIndex].classList.add('active');
                }

                // Show the first image initially
                if (images.length > 0) {
                    images[0].classList.add('active');
                }

                // Start carousel if there's more than one image
                if (images.length > 1) {
                    setInterval(showNextImage, 6000); // Change image every 6 seconds
                }
            }

            // Smooth scrolling for navigation links
            document.querySelectorAll('nav ul li a').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    const targetId = this.getAttribute('href').substring(1);
                    if (targetId === 'projectsModal') {
                        return;
                    }
                    e.preventDefault();
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start' // Scroll to the start of the element
                        });
                    }
                });
            });

             // Smooth scrolling for hero buttons
            const heroPrimaryBtn = document.querySelector('#home .btn-primary');
            if (heroPrimaryBtn) { // Check if the element exists
                heroPrimaryBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.getElementById('our-projects').scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                });
            }

            const heroSecondaryBtn = document.querySelector('#home .btn-secondary');
            if (heroSecondaryBtn) { // Check if the element exists
                heroSecondaryBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.getElementById('contact').scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                });
            }

            // Close side menu when a link inside it is clicked
            const sideNavLinks = document.querySelectorAll('#mySidenav ul li a');
            sideNavLinks.forEach(link => {
                link.addEventListener('click', function() {
                    closeNav();
                });
            });
        });
    </script>
</body>
</html>
