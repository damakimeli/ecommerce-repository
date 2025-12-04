<?php
require_once 'notifications.php';

function displayNotifications($userId) {
    $notifications = getUnreadNotifications($userId);
    $count = count($notifications);
    
    if ($count > 0) {
        echo '<div class="dropdown">
                <button class="btn btn-link position-relative" type="button" id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        ' . $count . '
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown" style="width: 300px;">';
        
        foreach ($notifications as $notification) {
            $typeClass = match($notification['type']) {
                'success' => 'text-success',
                'warning' => 'text-warning',
                'danger' => 'text-danger',
                default => 'text-info'
            };
            
            echo '<li class="dropdown-item">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="mb-0 ' . $typeClass . '">' . htmlspecialchars($notification['title']) . '</h6>
                            <small class="text-muted">' . htmlspecialchars($notification['message']) . '</small>
                        </div>
                        <div class="ms-2">
                            <button type="button" class="btn btn-sm btn-link mark-read" data-id="' . $notification['id'] . '">
                                <i class="bi bi-check2"></i>
                            </button>
                        </div>
                    </div>
                  </li>';
        }
        
        echo '<li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-center" href="#" id="markAllRead">Mark all as read</a></li>
              </ul>
            </div>';
        
        // Add JavaScript for handling notification actions
        echo '<script>
                document.addEventListener("DOMContentLoaded", function() {
                    // Mark single notification as read
                    document.querySelectorAll(".mark-read").forEach(button => {
                        button.addEventListener("click", function() {
                            const id = this.dataset.id;
                            fetch("ajax/mark_notification_read.php", {
                                method: "POST",
                                headers: {
                                    "Content-Type": "application/x-www-form-urlencoded",
                                },
                                body: "id=" + id
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    this.closest("li").remove();
                                    updateNotificationCount();
                                }
                            });
                        });
                    });
                    
                    // Mark all notifications as read
                    document.getElementById("markAllRead").addEventListener("click", function(e) {
                        e.preventDefault();
                        fetch("ajax/mark_all_notifications_read.php", {
                            method: "POST"
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                document.querySelectorAll(".dropdown-item").forEach(item => {
                                    if (!item.classList.contains("text-center")) {
                                        item.remove();
                                    }
                                });
                                updateNotificationCount();
                            }
                        });
                    });
                    
                    function updateNotificationCount() {
                        const badge = document.querySelector(".badge");
                        const count = document.querySelectorAll(".dropdown-item:not(.text-center)").length;
                        badge.textContent = count;
                        if (count === 0) {
                            badge.style.display = "none";
                        }
                    }
                });
              </script>';
    }
}
?> 