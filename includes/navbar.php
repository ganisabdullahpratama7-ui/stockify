<header class="navbar">
    <div class="navbar-left">
        <div>
            <h3>Dashboard</h3>
            <p>Selamat datang di Stockify Admin Panel</p>
        </div>
    </div>
    
    <div class="navbar-right">
        <div class="admin-profile">
            <div class="admin-avatar">
                <?php
                echo strtoupper(substr(
                    $_SESSION['full_name'],
                    0,
                    1
                ));
                ?>
            </div>
            <div class="admin-info">
                <strong>
                    <?php
                    echo htmlspecialchars($_SESSION['full_name']);
                    ?>
                </strong>
                <small>Administrator</small>
            </div>
        </div>
        <a href="/stockify/auth/logout.php" class="logout-btn">
            Logout
        </a>
    </div>
</header>