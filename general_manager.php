<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>نبذة عن المدير العام</title>
    <link rel="icon" type="image/x-icon" href="images/logot.ico">
    <style>
        body {
            background: url('images/flag.jpg') no-repeat top right;
            background-size: 1600px 900px;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 0;
        }

        .content {
            position: relative;
            z-index: 1;
            max-width: 1000px;
            margin: 60px auto;
            background: rgba(201, 182, 182, 0.72);
            border-radius: 16px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            display: flex;
            flex-direction: row-reverse;
            overflow: hidden;
        }

        .profile-pic {
        
           padding: 44px 25px;
            text-align: center;
            background: rgba(255, 255, 255, 0.72);
        }

        .profile-pic img {
width: 239px;
  height: 250px;
            object-fit: cover;
           
border: 4px solid #007b5e;
            box-shadow: 0 4px 12px rgba(255, 255, 255, 0.72);
        }

        .info {
            flex: 2;
            padding: 40px 30px;
        }

        .info h2 {
            margin-top: 0;
            font-size: 28px;
            color: #0a4c34;
        }

        .info p {
            font-size: 18px;
            color: #222;
            line-height: 1.8;
            margin-bottom: 16px;
        }

        @media (max-width: 768px) {
            .content {
                flex-direction: column-reverse;
                margin: 20px;
            }

            .profile-pic img {
                width: 180px;
                height: 180px;
            }

            .profile-pic, .info {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="content">
    <div class="profile-pic">
        <img src="uploads/abokhalaf.jpg" alt="صورة المدير العام">
    </div>
    <div class="info">
        <h2>السيد فواز بن خلف بن سالم الهرفي البلوي</h2>
        <p>
            يشغل منصب المدير العام لشركة إسناد المدن للتجارة والصناعة والمقاولات المحدودة، ويقود كافة الأعمال الإدارية والاستراتيجية بكل كفاءة وتميز.
        </p>
       
        <p>
            من خلال قيادته الحكيمة، تسعى الشركة لتحقيق الريادة في قطاع المقاولات والصناعة، والمساهمة في التنمية المستدامة للمشاريع التي تنفذها.
        </p>
    </div>
</div>

</body>
</html>
