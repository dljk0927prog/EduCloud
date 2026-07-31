<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include_once 'languages.php';

// 获取当前主题设置
$current_theme = "light";
if (isset($_SESSION['theme'])) {
    $current_theme = $_SESSION['theme'];
} else {
    include "db.php";
    $res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
    if ($res && $row = $res->fetch_assoc()) {
        $current_theme = $row['setting_value'];
    }
}

// 获取页面信息
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : 'user';

// User Manual 内容配置
$manuals = [
    'dashboard' => [
        'user' => [
            'title' => Language::get('user_dashboard_manual_title'),
            'description' => Language::get('user_dashboard_manual_desc'),
            'permissions' => [
                Language::get('view_personal_files_stats'),
                Language::get('upload_files_to_personal_space'),
                Language::get('manage_personal_folders'),
                Language::get('view_join_groups'),
                Language::get('modify_personal_profile_settings')
            ],
            'features' => [
                [
                    'icon' => '📤',
                    'name' => Language::get('upload_files_feature'),
                    'description' => Language::get('upload_files_feature_desc')
                ],
                [
                    'icon' => '📁',
                    'name' => Language::get('my_files_feature'),
                    'description' => Language::get('my_files_feature_desc')
                ],
                [
                    'icon' => '📂',
                    'name' => Language::get('folder_overview_feature'),
                    'description' => Language::get('folder_overview_feature_desc')
                ],
                [
                    'icon' => '👥',
                    'name' => Language::get('my_groups_feature'),
                    'description' => Language::get('my_groups_feature_desc')
                ],
                [
                    'icon' => '🤝',
                    'name' => Language::get('share_requests_feature'),
                    'description' => Language::get('share_requests_feature_desc')
                ]
            ],
            'steps' => [
                Language::get('step_1_upload'),
                Language::get('step_2_view_files'),
                Language::get('step_3_join_groups'),
                Language::get('step_4_settings')
            ]
        ],
        'admin' => [
            'title' => Language::get('admin_dashboard_manual_title'),
            'description' => Language::get('admin_dashboard_manual_desc'),
            'permissions' => [
                Language::get('manage_all_user_accounts'),
                Language::get('create_manage_groups'),
                Language::get('view_manage_all_files'),
                Language::get('appoint_group_admins'),
                Language::get('review_user_applications'),
                Language::get('system_settings_config')
            ],
            'features' => [
                [
                    'icon' => '👥',
                    'name' => Language::get('manage_users_feature'),
                    'description' => Language::get('manage_users_feature_desc')
                ],
                [
                    'icon' => '🏢',
                    'name' => Language::get('manage_groups_feature'),
                    'description' => Language::get('manage_groups_feature_desc')
                ],
                [
                    'icon' => '📋',
                    'name' => Language::get('appoint_leaders_feature'),
                    'description' => Language::get('appoint_leaders_feature_desc')
                ],
                [
                    'icon' => '📁',
                    'name' => Language::get('manage_files_feature'),
                    'description' => Language::get('manage_files_feature_desc')
                ]
            ],
            'steps' => [
                Language::get('step_1_manage_users'),
                Language::get('step_2_create_groups'),
                Language::get('step_3_appoint_leaders'),
                Language::get('step_4_monitor_files')
            ]
        ]
    ],
    'group_view' => [
        'user' => [
            'title' => Language::get('group_details_manual_title'),
            'description' => Language::get('group_details_manual_desc'),
            'permissions' => [
                Language::get('view_group_files_folders'),
                Language::get('download_group_shared_resources'),
                Language::get('upload_files_need_leader_permission'),
                Language::get('manage_group_settings')
            ],
            'features' => [
                [
                    'icon' => '📂',
                    'name' => Language::get('group_files_feature'),
                    'description' => Language::get('group_files_feature_desc')
                ],
                [
                    'icon' => '🗂️',
                    'name' => Language::get('folders_feature'),
                    'description' => Language::get('folders_feature_desc')
                ],
                [
                    'icon' => '👥',
                    'name' => Language::get('group_members_feature'),
                    'description' => Language::get('group_members_feature_desc')
                ]
            ]
        ],
        'leader' => [
            'title' => Language::get('leader_group_manual_title'),
            'description' => Language::get('leader_group_manual_desc'),
            'permissions' => [
                Language::get('upload_manage_group_files'),
                Language::get('create_organize_folders'),
                Language::get('invite_new_members'),
                Language::get('manage_group_settings_leader'),
                Language::get('set_other_admins')
            ],
            'features' => [
                [
                    'icon' => '📤',
                    'name' => Language::get('upload_files_for_group_feature'),
                    'description' => Language::get('upload_files_for_group_feature_desc')
                ],
                [
                    'icon' => '📁',
                    'name' => Language::get('create_folders_feature'),
                    'description' => Language::get('create_folders_feature_desc')
                ],
                [
                    'icon' => '⚙️',
                    'name' => Language::get('group_settings_feature'),
                    'description' => Language::get('group_settings_feature_desc')
                ]
            ]
        ]
    ],
    'group_members' => [
        'leader' => [
            'title' => Language::get('member_management_manual_title'),
            'description' => Language::get('member_management_manual_desc'),
            'permissions' => [
                Language::get('invite_new_members_to_group'),
                Language::get('review_member_applications'),
                Language::get('set_revoke_admins'),
                Language::get('remove_group_members_owner_only')
            ],
            'features' => [
                [
                    'icon' => '➕',
                    'name' => Language::get('invite_members_feature'),
                    'description' => Language::get('invite_members_feature_desc')
                ],
                [
                    'icon' => '⏳',
                    'name' => Language::get('handle_applications_feature'),
                    'description' => Language::get('handle_applications_feature_desc')
                ],
                [
                    'icon' => '⚙️',
                    'name' => Language::get('management_mode_feature'),
                    'description' => Language::get('management_mode_feature_desc')
                ]
            ],
            'steps' => [
                Language::get('step_1_search_users'),
                Language::get('step_2_fill_message'),
                Language::get('step_3_review_applications'),
                Language::get('step_4_set_admin')
            ]
        ]
    ],
    'view_files' => [
        'user' => [
            'title' => Language::get('file_management_manual_title'),
            'description' => Language::get('file_management_manual_desc'),
            'permissions' => [
                Language::get('view_personal_uploaded_files'),
                Language::get('search_filter_files'),
                Language::get('download_files_locally'),
                Language::get('delete_own_files')
            ],
            'features' => [
                [
                    'icon' => '🔍',
                    'name' => Language::get('search_files_feature'),
                    'description' => Language::get('search_files_feature_desc')
                ],
                [
                    'icon' => '🗂️',
                    'name' => Language::get('file_filtering_feature'),
                    'description' => Language::get('file_filtering_feature_desc')
                ],
                [
                    'icon' => '📥',
                    'name' => Language::get('download_files_feature'),
                    'description' => Language::get('download_files_feature_desc')
                ]
            ]
        ]
    ],
    'admin_dashboard' => [
        'admin' => [
            'title' => Language::get('admin_control_center_manual_title'),
            'description' => Language::get('admin_control_center_manual_desc'),
            'permissions' => [
                Language::get('manage_all_user_accounts_admin'),
                Language::get('create_manage_all_groups'),
                Language::get('view_manage_system_files'),
                Language::get('appoint_revoke_leader_permissions'),
                Language::get('review_all_user_applications'),
                Language::get('system_settings_maintenance')
            ],
            'features' => [
                [
                    'icon' => '👥',
                    'name' => Language::get('user_management_feature'),
                    'description' => Language::get('user_management_feature_desc')
                ],
                [
                    'icon' => '🏢',
                    'name' => Language::get('group_management_feature'),
                    'description' => Language::get('group_management_feature_desc')
                ],
                [
                    'icon' => '📋',
                    'name' => Language::get('permission_assignment_feature'),
                    'description' => Language::get('permission_assignment_feature_desc')
                ],
                [
                    'icon' => '📊',
                    'name' => Language::get('data_statistics_feature'),
                    'description' => Language::get('data_statistics_feature_desc')
                ]
            ],
            'steps' => [
                Language::get('step_1_quick_status'),
                Language::get('step_2_add_teachers'),
                Language::get('step_3_create_groups'),
                Language::get('step_4_monitor_performance')
            ]
        ]
    ],
    'all_groups' => [
        'user' => [
            'title' => Language::get('my_groups_manual_title'),
            'description' => Language::get('my_groups_manual_desc'),
            'permissions' => [
                Language::get('view_joined_groups'),
                Language::get('apply_join_new_groups'),
                Language::get('view_group_basic_info')
            ],
            'features' => [
                [
                    'icon' => '🔍',
                    'name' => Language::get('search_groups_feature'),
                    'description' => Language::get('search_groups_feature_desc')
                ],
                [
                    'icon' => '📋',
                    'name' => Language::get('group_info_feature'),
                    'description' => Language::get('group_info_feature_desc')
                ]
            ]
        ]
    ],
    'all_files' => [
        'admin' => [
            'title' => Language::get('system_file_management_manual_title'),
            'description' => Language::get('system_file_management_manual_desc'),
            'permissions' => [
                Language::get('view_all_user_files'),
                Language::get('download_any_files'),
                Language::get('delete_inappropriate_files'),
                Language::get('set_file_pin_reminders')
            ],
            'features' => [
                [
                    'icon' => '🔍',
                    'name' => Language::get('global_search_feature'),
                    'description' => Language::get('global_search_feature_desc')
                ],
                [
                    'icon' => '📌',
                    'name' => Language::get('pin_notifications_feature'),
                    'description' => Language::get('pin_notifications_feature_desc')
                ],
                [
                    'icon' => '🗑️',
                    'name' => Language::get('file_management_admin_feature'),
                    'description' => Language::get('file_management_admin_feature_desc')
                ]
            ]
        ]
    ],
    'login' => [
        'user' => [
            'title' => Language::get('login_manual_title'),
            'description' => Language::get('login_manual_desc'),
            'permissions' => [
                Language::get('enter_username_password'),
                Language::get('remember_login_status'),
                Language::get('forgot_password_recovery')
            ],
            'features' => [
                [
                    'icon' => '🔐',
                    'name' => Language::get('secure_login_feature'),
                    'description' => Language::get('secure_login_feature_desc')
                ],
                [
                    'icon' => '💾',
                    'name' => Language::get('remember_me_feature'),
                    'description' => Language::get('remember_me_feature_desc')
                ],
                [
                    'icon' => '🔑',
                    'name' => Language::get('forgot_password_feature'),
                    'description' => Language::get('forgot_password_feature_desc')
                ]
            ]
        ]
    ],
    'register' => [
        'user' => [
            'title' => Language::get('register_manual_title'),
            'description' => Language::get('register_manual_desc'),
            'permissions' => [
                Language::get('create_new_account'),
                Language::get('fill_registration_info'),
                Language::get('confirm_password_match'),
                Language::get('complete_registration')
            ],
            'features' => [
                [
                    'icon' => '👤',
                    'name' => Language::get('username_registration_feature'),
                    'description' => Language::get('username_registration_feature_desc')
                ],
                [
                    'icon' => '📧',
                    'name' => Language::get('email_registration_feature'),
                    'description' => Language::get('email_registration_feature_desc')
                ],
                [
                    'icon' => '🔒',
                    'name' => Language::get('password_setting_feature'),
                    'description' => Language::get('password_setting_feature_desc')
                ]
            ]
        ]
    ],
    'user_settings' => [
        'user' => [
            'title' => Language::get('personal_settings_manual_title'),
            'description' => Language::get('personal_settings_manual_desc'),
            'permissions' => [
                Language::get('edit_personal_profile'),
                Language::get('change_password'),
                Language::get('select_theme_preference'),
                Language::get('language_preference')
            ],
            'features' => [
                [
                    'icon' => '✏️',
                    'name' => Language::get('profile_editing_feature'),
                    'description' => Language::get('profile_editing_feature_desc')
                ],
                [
                    'icon' => '🔑',
                    'name' => Language::get('password_change_feature'),
                    'description' => Language::get('password_change_feature_desc')
                ],
                [
                    'icon' => '🎨',
                    'name' => Language::get('theme_selection_feature'),
                    'description' => Language::get('theme_selection_feature_desc')
                ],
                [
                    'icon' => '🌐',
                    'name' => Language::get('language_selection_feature'),
                    'description' => Language::get('language_selection_feature_desc')
                ]
            ]
        ]
    ],
    'settings' => [
        'admin' => [
            'title' => Language::get('system_settings_manual_title'),
            'description' => Language::get('system_settings_manual_desc'),
            'permissions' => [
                Language::get('system_language_config'),
                Language::get('background_image_setting'),
                Language::get('system_maintenance'),
                Language::get('global_settings_management')
            ],
            'features' => [
                [
                    'icon' => '🌐',
                    'name' => Language::get('language_config_feature'),
                    'description' => Language::get('language_config_feature_desc')
                ],
                [
                    'icon' => '🖼️',
                    'name' => Language::get('background_setting_feature'),
                    'description' => Language::get('background_setting_feature_desc')
                ],
                [
                    'icon' => '🔧',
                    'name' => Language::get('maintenance_feature'),
                    'description' => Language::get('maintenance_feature_desc')
                ],
                [
                    'icon' => '⚙️',
                    'name' => Language::get('global_config_feature'),
                    'description' => Language::get('global_config_feature_desc')
                ]
            ]
        ]
    ],
    'notifications' => [
        'user' => [
            'title' => Language::get('notifications_manual_title'),
            'description' => Language::get('notifications_manual_desc'),
            'permissions' => [
                Language::get('view_all_notifications'),
                Language::get('mark_notifications_read'),
                Language::get('clear_old_notifications'),
                Language::get('notification_settings')
            ],
            'features' => [
                [
                    'icon' => '📋',
                    'name' => Language::get('notification_list_feature'),
                    'description' => Language::get('notification_list_feature_desc')
                ],
                [
                    'icon' => '✅',
                    'name' => Language::get('mark_read_feature'),
                    'description' => Language::get('mark_read_feature_desc')
                ],
                [
                    'icon' => '🗑️',
                    'name' => Language::get('clear_notifications_feature'),
                    'description' => Language::get('clear_notifications_feature_desc')
                ],
                [
                    'icon' => '⚙️',
                    'name' => Language::get('notification_preferences_feature'),
                    'description' => Language::get('notification_preferences_feature_desc')
                ]
            ]
        ]
    ],
    'share' => [
        'user' => [
            'title' => Language::get('file_sharing_manual_title'),
            'description' => Language::get('file_sharing_manual_desc'),
            'permissions' => [
                Language::get('share_files_with_others'),
                Language::get('manage_shared_files'),
                Language::get('accept_share_requests'),
                Language::get('revoke_file_sharing')
            ],
            'features' => [
                [
                    'icon' => '📤',
                    'name' => Language::get('file_sharing_feature'),
                    'description' => Language::get('file_sharing_feature_desc')
                ],
                [
                    'icon' => '📋',
                    'name' => Language::get('share_management_feature'),
                    'description' => Language::get('share_management_feature_desc')
                ],
                [
                    'icon' => '✅',
                    'name' => Language::get('accept_shares_feature'),
                    'description' => Language::get('accept_shares_feature_desc')
                ],
                [
                    'icon' => '❌',
                    'name' => Language::get('revoke_shares_feature'),
                    'description' => Language::get('revoke_shares_feature_desc')
                ]
            ]
        ]
    ],
    'folder_view' => [
        'user' => [
            'title' => Language::get('folder_management_manual_title'),
            'description' => Language::get('folder_management_manual_desc'),
            'permissions' => [
                Language::get('create_new_folders'),
                Language::get('organize_files_in_folders'),
                Language::get('rename_delete_folders'),
                Language::get('set_folder_permissions')
            ],
            'features' => [
                [
                    'icon' => '📁',
                    'name' => Language::get('folder_creation_feature'),
                    'description' => Language::get('folder_creation_feature_desc')
                ],
                [
                    'icon' => '📂',
                    'name' => Language::get('file_organization_feature'),
                    'description' => Language::get('file_organization_feature_desc')
                ],
                [
                    'icon' => '✏️',
                    'name' => Language::get('folder_management_feature'),
                    'description' => Language::get('folder_management_feature_desc')
                ],
                [
                    'icon' => '🔒',
                    'name' => Language::get('folder_permissions_feature'),
                    'description' => Language::get('folder_permissions_feature_desc')
                ]
            ]
        ]
    ],
    'group_requests' => [
        'leader' => [
            'title' => Language::get('group_requests_manual_title'),
            'description' => Language::get('group_requests_manual_desc'),
            'permissions' => [
                Language::get('view_pending_requests'),
                Language::get('approve_reject_requests'),
                Language::get('send_group_invitations'),
                Language::get('manage_group_membership')
            ],
            'features' => [
                [
                    'icon' => '📋',
                    'name' => Language::get('request_review_feature'),
                    'description' => Language::get('request_review_feature_desc')
                ],
                [
                    'icon' => '✅',
                    'name' => Language::get('approval_management_feature'),
                    'description' => Language::get('approval_management_feature_desc')
                ],
                [
                    'icon' => '📤',
                    'name' => Language::get('invitation_sending_feature'),
                    'description' => Language::get('invitation_sending_feature_desc')
                ],
                [
                    'icon' => '👥',
                    'name' => Language::get('membership_management_feature'),
                    'description' => Language::get('membership_management_feature_desc')
                ]
            ]
        ]
    ],
    'profile' => [
        'user' => [
            'title' => Language::get('profile_manual_title'),
            'description' => Language::get('profile_manual_desc'),
            'permissions' => [
                Language::get('view_profile_info'),
                Language::get('edit_profile_details'),
                Language::get('update_contact_info'),
                Language::get('manage_account_settings')
            ],
            'features' => [
                [
                    'icon' => '👁️',
                    'name' => Language::get('profile_viewing_feature'),
                    'description' => Language::get('profile_viewing_feature_desc')
                ],
                [
                    'icon' => '✏️',
                    'name' => Language::get('profile_editing_feature'),
                    'description' => Language::get('profile_editing_feature_desc')
                ],
                [
                    'icon' => '📧',
                    'name' => Language::get('contact_update_feature'),
                    'description' => Language::get('contact_update_feature_desc')
                ],
                [
                    'icon' => '⚙️',
                    'name' => Language::get('account_management_feature'),
                    'description' => Language::get('account_management_feature_desc')
                ]
            ]
        ]
    ]
];

// 获取当前页面的手册内容
$manual_content = null;
if (isset($manuals[$page])) {
    if (isset($manuals[$page][$role])) {
        $manual_content = $manuals[$page][$role];
    } elseif (isset($manuals[$page]['user'])) {
        $manual_content = $manuals[$page]['user'];
    }
}

// 如果没有找到对应内容，使用默认内容
if (!$manual_content) {
    $manual_content = [
        'title' => Language::get('user_manual_title'),
        'description' => Language::get('user_manual_description'),
        'permissions' => [
            Language::get('view_personal_files_stats'),
            Language::get('view_join_groups')
        ],
        'features' => [
            [
                'icon' => '🔀',
                'name' => Language::get('language_switching'),
                'description' => Language::get('language_switching_desc')
            ],
            [
                'icon' => '🌗',
                'name' => Language::get('theme_switching'),
                'description' => Language::get('theme_switching_desc')
            ]
        ],
        'steps' => [
            Language::get('step_1_familiarize_layout'),
            Language::get('step_2_navigate_functions'),
            Language::get('step_3_help_manual')
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $manual_content['title']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-gradient-primary);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
            transition: all 0.3s ease;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease-out;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px;
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
        }

        .header h1 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 15px;
        }

        .header p {
            font-size: 16px;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
        }

        .section {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            animation: slideInUp 0.6s ease-out;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .permissions-list {
            list-style: none;
            padding: 0;
        }

        .permissions-list li {
            padding: 8px 0;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .feature-card {
            background: var(--gradient-card);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-large);
        }

        .feature-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .feature-icon {
            font-size: 24px;
        }

        .feature-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .feature-description {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .steps-list {
            list-style: none;
            padding: 0;
        }

        .steps-list li {
            padding: 12px 0;
            font-size: 15px;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
        }

        .steps-list li:last-child {
            border-bottom: none;
        }

        .close-btn {
            position: fixed;
            top: 30px;
            right: 30px;
            background: var(--gradient-danger);
            color: var(--button-text);
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 20px;
            cursor: pointer;
            box-shadow: var(--shadow-large);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .close-btn:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow-extra);
        }

        /* 动画 */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* 深色模式增强 */
        [data-theme="dark"] .header {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .section {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .feature-card {
            background: linear-gradient(135deg, #333333, #262626);
            border: 2px solid #505050;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .header {
                padding: 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .section {
                padding: 20px;
            }

            .feature-grid {
                grid-template-columns: 1fr;
            }

            .close-btn {
                top: 20px;
                right: 20px;
                width: 40px;
                height: 40px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <button class="close-btn" onclick="window.close()" title="<?php echo Language::get('close_manual'); ?>">×</button>
    
    <div class="container">
        <div class="header">
            <h1><?php echo $manual_content['title']; ?></h1>
            <p><?php echo $manual_content['description']; ?></p>
        </div>

        <?php if (isset($manual_content['permissions'])): ?>
        <div class="section">
            <h2 class="section-title">
                <span>🔐</span>
                <span><?php echo Language::get('your_permissions'); ?></span>
            </h2>
            <ul class="permissions-list">
                <?php foreach ($manual_content['permissions'] as $permission): ?>
                <li><?php echo $permission; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if (isset($manual_content['features'])): ?>
        <div class="section">
            <h2 class="section-title">
                <span>⚡</span>
                <span><?php echo Language::get('feature_description'); ?></span>
            </h2>
            <div class="feature-grid">
                <?php foreach ($manual_content['features'] as $feature): ?>
                <div class="feature-card">
                    <div class="feature-header">
                        <span class="feature-icon"><?php echo $feature['icon']; ?></span>
                        <span class="feature-name"><?php echo $feature['name']; ?></span>
                    </div>
                    <div class="feature-description"><?php echo $feature['description']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (isset($manual_content['steps'])): ?>
        <div class="section">
            <h2 class="section-title">
                <span>📝</span>
                <span><?php echo Language::get('operation_steps'); ?></span>
            </h2>
            <ul class="steps-list">
                <?php foreach ($manual_content['steps'] as $step): ?>
                <li><?php echo $step; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="section">
            <h2 class="section-title">
                <span>💡</span>
                <span><?php echo Language::get('usage_tips'); ?></span>
            </h2>
            <div class="feature-grid">
                <div class="feature-card">
                    <div class="feature-header">
                        <span class="feature-icon">🔀</span>
                        <span class="feature-name"><?php echo Language::get('language_switching'); ?></span>
                    </div>
                    <div class="feature-description"><?php echo Language::get('language_switching_desc'); ?></div>
                </div>
                <div class="feature-card">
                    <div class="feature-header">
                        <span class="feature-icon">🌗</span>
                        <span class="feature-name"><?php echo Language::get('theme_switching'); ?></span>
                    </div>
                    <div class="feature-description"><?php echo Language::get('theme_switching_desc'); ?></div>
                </div>
                <div class="feature-card">
                    <div class="feature-header">
                        <span class="feature-icon">💾</span>
                        <span class="feature-name"><?php echo Language::get('auto_save'); ?></span>
                    </div>
                    <div class="feature-description"><?php echo Language::get('auto_save_desc'); ?></div>
                </div>
                <div class="feature-card">
                    <div class="feature-header">
                        <span class="feature-icon">📱</span>
                        <span class="feature-name"><?php echo Language::get('responsive_design'); ?></span>
                    </div>
                    <div class="feature-description"><?php echo Language::get('responsive_design_desc'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // 键盘快捷键支持
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.close();
            }
        });

        // 点击空白区域关闭（可选）
        document.addEventListener('click', function(e) {
            if (e.target === document.body) {
                // window.close(); // 取消注释以启用点击空白关闭
            }
        });
    </script>
</body>
</html>
