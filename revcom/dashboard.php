<?php
session_start();
include "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}

// Get user profile from database
$stmt = $conn->prepare("SELECT username, name, email, created_at FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$api_key = "1163142a130a2e01a5fb73752ac05995";
$tmdb_url = "https://api.themoviedb.org/3/movie/popular?api_key=$api_key&language=en-US&page=1";

$movies_json = file_get_contents($tmdb_url);
$movies = json_decode($movies_json, true)['results'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>REVCOM - Dashboard</title>
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,800" rel="stylesheet">
    <style>
        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(to right, #dd353d, #210b0c);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #fff;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 40px;
            background: rgba(0,0,0,0.5);
        }

        header h1 {
            font-size: 24px;
            font-weight: 800;
        }

        .logout {
            background: #fff;
            color: #dd353d;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        .logout:hover {
            background: #dd353d;
            color: #fff;
        }

        .movie-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 25px;
            padding: 40px 20px;
        }

        .movie-card {
            background: #fff;
            color: #000;
            width: 220px;
            border-radius: 15px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .movie-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0,0,0,0.3);
        }

        .movie-card img {
            width: 100%;
            height: 300px;
            object-fit: cover;
        }

        .movie-card h3 {
            margin: 10px;
            font-size: 18px;
            font-weight: 700;
            text-align: center;
        }

        .movie-card p {
            margin: 0 10px 10px;
            font-size: 14px;
            text-align: center;
        }

        .review-btn {
            display: block;
            margin: 10px auto 15px;
            background: #dd353d;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        .review-btn:hover {
            background: #ff6b5c;
        }

        @media(max-width: 600px){
            .movie-card {
                width: 80%;
            }
        }

        .profile-btn {
            background: rgba(255,255,255,0.2);
            color: #fff;
            border: 2px solid #fff;
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            margin-left: 10px;
        }
        .profile-btn:hover {
            background: #fff;
            color: #dd353d;
        }

        .profile-dropdown {
            display: none;
            position: absolute;
            top: 80px;
            right: 40px;
            background: rgba(0,0,0,0.9);
            border-radius: 15px;
            padding: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            z-index: 1000;
            min-width: 300px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.5);
        }

        .profile-dropdown.active {
            display: block;
        }

        .profile-dropdown h3 {
            margin-top: 0;
            font-size: 18px;
            border-bottom: 2px solid #dd353d;
            padding-bottom: 10px;
        }

        .profile-item {
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .profile-item:last-child {
            border-bottom: none;
        }

        .profile-item strong {
            color: #dd353d;
            display: block;
            margin-bottom: 5px;
            font-size: 11px;
            text-transform: uppercase;
        }

        .profile-item p {
            margin: 0;
            font-size: 14px;
            word-break: break-all;
        }

        .profile-item.hidden-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .profile-item.hidden-info p {
            flex: 1;
        }

        .toggle-btn {
            background: #dd353d;
            color: #fff;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            cursor: pointer;
            margin-left: 10px;
            transition: 0.3s;
        }

        .toggle-btn:hover {
            background: #ff6b5c;
        }

        .hidden-content {
            display: none;
        }

        .hidden-content.visible {
            display: block;
        }
    </style>
</head>
<body>

<script>
function toggleProfile() {
    const profileDropdown = document.getElementById('profileDropdown');
    profileDropdown.classList.toggle('active');
}

function toggleVisibility(contentId, btnId) {
    const content = document.getElementById(contentId);
    const btn = document.getElementById(btnId);
    
    content.classList.toggle('visible');
    
    if (content.classList.contains('visible')) {
        btn.textContent = 'Hide';
        btn.style.background = '#888';
    } else {
        btn.textContent = 'Show';
        btn.style.background = '#dd353d';
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const profileDropdown = document.getElementById('profileDropdown');
    const profileBtn = event.target.closest('.profile-btn');
    
    if (!profileBtn && !profileDropdown.contains(event.target)) {
        profileDropdown.classList.remove('active');
    }
});
</script>

<header>
    <h1>Welcome to REVCOM, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
    <div>
        <button class="profile-btn" onclick="toggleProfile()">👤 Profile</button>
        <button class="logout" onclick="window.location.href='logout.php'">Logout</button>
    </div>
</header>

<div class="profile-dropdown" id="profileDropdown">
    <h3>Account Info</h3>
    <div class="profile-item">
        <strong>Username</strong>
        <p><?php echo htmlspecialchars($user['username']); ?></p>
    </div>
    <div class="profile-item hidden-info">
        <div>
            <strong>Full Name</strong>
            <p class="hidden-content" id="nameContent"><?php echo htmlspecialchars($user['name']); ?></p>
            <p style="color: #999; margin: 0;">••••••••••</p>
        </div>
        <button class="toggle-btn" onclick="toggleVisibility('nameContent', 'nameBtn')">Show</button>
    </div>
    <div class="profile-item hidden-info">
        <div>
            <strong>Email</strong>
            <p class="hidden-content" id="emailContent"><?php echo htmlspecialchars($user['email']); ?></p>
            <p style="color: #999; margin: 0;">••••••••••</p>
        </div>
        <button class="toggle-btn" id="emailBtn" onclick="toggleVisibility('emailContent', 'emailBtn')">Show</button>
    </div>
    <div class="profile-item">
        <strong>Member Since</strong>
        <p><?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
    </div>
</div>

<h2 style="text-align: center; padding: 20px 0; margin-bottom: 0;">Popular Movies</h2>

<div class="movie-container">
    <?php foreach($movies as $movie): ?>
        <div class="movie-card">
            <img src="https://image.tmdb.org/t/p/w500<?php echo $movie['poster_path']; ?>" alt="<?php echo $movie['title']; ?>">
            <h3><?php echo $movie['title']; ?></h3>
            <p>Rating: <?php echo $movie['vote_average']; ?>/10</p>
            <button class="review-btn" onclick="window.location.href='reviews.php?movie_id=<?php echo $movie['id']; ?>'">Write Review</button>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
