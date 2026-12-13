# TBB School Sub-Accounts

Plugin to allow schools to create and manage sub-accounts for teachers and parents via unique registration link.

## Features
**Unique Registration URLs** - Each school gets unique links for teachers and parents
**Automatic Account Creation** - Sub-users register themselves with email and password
**School-user Relationship** Maintain database relationships between schools and sub-users.
**School Dashboard** - Schools can view and manage their registration URLs and sub-users
**Admin Management** - Site admins can view all schools, tokens and relationships
**Email Notifications** - Automatic welcome emails to new users
**Secure Tokens** - 64-character unique tokens for each registration link

## Installation

1. Upload the `tbb-sub-accounts` folder to `/wp-content/plugins/`
2. Activate the plugin throgh the 'Plugins' menu in Wordpress
3. Database tables will be created automatically

## Usage

### For Schools

1. Go to your account dashboard.
2. Add shortcodes to your dashboard page:
    - `[tbb_school_registration_urls]` - Displays registration links
    - `[tbb_school_subusers_list]` - Links all sub-users

3. Click "Generate Link" for teachers and or parents
4. Copy the unique URL and share it
5. Users register via the link and are automatically linked to your school

### For Site Admins

1. Go to **School Accounts** in WordPress Admin
2. View all schools and their sub-user counts
3. View all registration tokens
4. Manage users and relationships

### For Sub-Users

1. Click the registration link provided by the school
2. Fill out the registration form with:
    - First Name
    - Last Name
    - Email Address
    - Password
3. Account is created automatically
4. User is redirected to the welcome page

## Dashboard structure

### wp_tbb_school_tokens
- `id` - Auto-increment ID
- `school_user_id` - WordPress user ID of the school
- `token` - Unique 64-character token
- `user_type` - 'teacher' or 'parents'
- `created_at` - Timestamp
- `expires_at` - Optional expiration
- `is_active` - Boolean

### wp_tbb_school_relationships
- `id` - Auto-increment ID
- `school_user_id` - School's WordPress user ID
- `subuser_id` - Sub-user's WordPress user ID
- `relationship_type` - 'teacher' or 'parents'
- `created_at` - Timestamp

## Shortcodes
- `[tbb_school_registration_urls]` - Registration URLs dashboard
- `[tbb_school_subusers_list]` - List of sub-users
- `[tbb_school_registration_form]` - Registration form (auto-added to registration page)

## Developer Notes

### Hooks Available

You can extend this plugin usng WordpRess Hooks

### File Structure

```
tbb-school-accounts/
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── frontend.css
│   └── js/
│       ├── admin.js
│       └── frontend.js
├── includes/
│   ├── admin-schools.php
│   ├── admin-tokens.php
│   ├── dashboard-urls.php
│   ├── dashboard-subusers.php
│   └── registration-form.php
├── tbb-school-accounts.php
└── README.md
```

## Changelog

### Version 1.0.0
- Initial Release
- School token generation
- Sub-user registration
- School Dashboard
- Admin Management
- Email Notifications