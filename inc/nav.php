<nav class="side-bar" role="navigation" aria-label="Main navigation">
            <div class="user-p">
                <img src="img/user-profile.png" alt="User profile">
                <h4>@<?= $_SESSION['username'] ?></h4>
            </div>
            
            <?php
                $user = "admin";
                if($user == "employee"){
            ?>
            <!--Employee Navigation Bar-->
            <ul>
                <li>
                    <a href="#">
                        <i class="fa fa-tachometer" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-tasks" aria-hidden="true"></i>
                        <span>My Task</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-user" aria-hidden="true"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-bell" aria-hidden="true"></i>
                        <span>Notifications</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-sign-out" aria-hidden="true"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
            
            <?php }else{ ?>
            <!-- Admin Navigation Bar -->
             <ul>
                <li>
                    <a href="#">
                        <i class="fa fa-tachometer" aria-hidden="true"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-users" aria-hidden="true"></i>
                        <span>Manage Users</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-plus" aria-hidden="true"></i>
                        <span>Create Task</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-tasks" aria-hidden="true"></i>
                        <span>All Tasks</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-bell" aria-hidden="true"></i>
                        <span>Notifications</span>
                    </a>
                </li>
                <li>
                    <a href="#">
                        <i class="fa fa-sign-out" aria-hidden="true"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
            <?php } ?>
        </nav>