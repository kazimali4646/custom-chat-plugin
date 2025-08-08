# Custom Chat Plugin for WordPress

A comprehensive real-time messaging solution for WordPress websites, designed specifically for job boards and mentorship platforms. This plugin enables seamless communication between candidates and mentors/employers with advanced features for message management.

## 🚀 Features

### Core Messaging Features
- **Real-time messaging** between users
- **User role-based messaging** (Candidates, Mentors, Employers)
- **Message history** with date grouping
- **Response time tracking** and display
- **Message search functionality** within conversations
- **Auto-scroll** to latest messages

### Message Management
- **Message favorites** - Save important messages with heart icons
- **Spam reporting** - Report unwanted conversations
- **Message archiving** - Organize conversations
- **User blocking** - Block unwanted users
- **Move to inbox** - Restore conversations from other folders

### User Interface
- **Responsive design** - Works on desktop and mobile
- **Modern chat interface** with user avatars
- **Dashboard integration** - Seamless integration with existing dashboards
- **Tabbed interface** - Inbox, Spam, Archive, and Blocked sections
- **Visual indicators** for different user roles (Mentor/Candidate)

### Technical Features
- **AJAX-powered** for smooth user experience
- **Auto-polling** for new messages (5-second intervals)
- **WordPress integration** with proper hooks and filters
- **Database optimization** with proper indexing
- **Security features** with nonce verification

## 📋 Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- MySQL 5.7 or higher
- jQuery (included with WordPress)

## 🛠️ Installation

1. **Download the plugin** files to your WordPress site
2. **Upload to plugins directory**: `/wp-content/plugins/custom-chat-plugin/`
3. **Activate the plugin** through WordPress admin panel
4. **Database tables** will be automatically created on activation

### File Structure
```
custom-chat-plugin/
├── assets/
│   ├── css/
│   │   └── chat.css
│   └── js/
│       └── chat.js
├── frontend/
│   └── dashboard-chat.php
├── includes/
│   └── chat-functions.php
└── custom-chat-plugin.php
```

## 🎯 Usage

### Shortcode
Use the shortcode `[messages]` to display the chat interface on any page or post.

### Dashboard Integration
The plugin automatically adds a "Messages" tab to both candidate and employer dashboards.

### User Roles Supported
- **Candidates** (`cs_candidate`)
- **Mentors/Providers** (`wpamelia-provider`)
- **Administrators** (`administrator`)

## 🗄️ Database Tables

The plugin creates the following database tables on activation:

### `wp_careersa_messages`
Stores all messages with sender/receiver information and timestamps.

### `wp_careersa_message_favorites`
Tracks user favorite messages.

### `wp_careersa_message_spam`
Stores spam reports for conversations.

### `wp_careersa_message_archive`
Tracks archived conversations.

### `wp_careersa_message_blocked`
Stores blocked user relationships.

## 🔧 Configuration

### AJAX Endpoints
The plugin provides several AJAX endpoints for functionality:

- `jsl_contact_host` - Send initial contact messages
- `fetch_chat_messages` - Load conversation history
- `fetch_new_messages` - Poll for new messages
- `send_chat_message` - Send new messages
- `toggle_favorite_message` - Mark/unmark favorites
- `report_conversation_as_spam` - Report spam
- `archive_conversation` - Archive conversations
- `block_conversation` - Block users
- `move_conversation_to_inbox` - Restore conversations

### CSS Customization
The plugin includes comprehensive CSS styling in `assets/css/chat.css` that can be customized to match your theme.

## 🎨 Customization

### Styling
Modify `assets/css/chat.css` to customize the appearance:
- Chat bubble colors
- User avatar styling
- Button designs
- Responsive breakpoints

### JavaScript
Customize `assets/js/chat.js` for:
- Polling intervals
- Animation effects
- Additional functionality

### PHP Functions
Extend `includes/chat-functions.php` to add:
- Custom message types
- Additional user roles
- Enhanced security features

## 🔒 Security Features

- **Nonce verification** for all AJAX requests
- **Input sanitization** for all user inputs
- **SQL prepared statements** to prevent injection
- **User authentication** checks
- **Role-based access** control

## 📱 Responsive Design

The plugin is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile phones
- All modern browsers

## 🚀 Performance

- **Optimized database queries** with proper indexing
- **Efficient polling** system (5-second intervals)
- **Minimal resource usage**
- **Cached user data** to reduce database calls

## 🐛 Troubleshooting

### Common Issues

1. **Messages not loading**
   - Check browser console for JavaScript errors
   - Verify AJAX URL is correct
   - Ensure user is logged in

2. **Styling issues**
   - Check if CSS file is loading properly
   - Verify theme compatibility
   - Clear browser cache

3. **Database errors**
   - Check WordPress database permissions
   - Verify table creation on plugin activation
   - Review error logs

### Debug Mode
Enable WordPress debug mode to see detailed error messages:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```


## 📝 Changelog

### Version 1.0.0
- Initial release
- Real-time messaging functionality
- Message management features
- Dashboard integration
- Responsive design
- Security features

## 🔄 Updates

The plugin will automatically create necessary database tables on activation. For updates, simply replace the plugin files and reactivate if needed.

---

**Note**: This plugin is designed for WordPress job board and mentorship platforms. Ensure compatibility with your specific theme and other plugins before deployment.
