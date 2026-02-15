# GoToWebinar Integration Application

A comprehensive PHP application for managing webinars with full GoToWebinar API integration. This application provides a complete CRUD system for webinars with automatic synchronization to GoToWebinar.

## Features

### Core Functionality
- ✅ **Complete CRUD Operations** for webinars (Create, Read, Update, Delete)
- ✅ **Single Event Support** - Each webinar has one associated event with date, time, and duration
- ✅ **GoToWebinar Integration** - Create webinars directly in GoToWebinar
- ✅ **Automatic Synchronization** - Updates to local webinars sync automatically to GoToWebinar
- ✅ **User Registration** - Register attendees for webinars through the application
- ✅ **OAuth 2.0 Authentication** - Secure connection to GoToWebinar API

### Key Capabilities
- Create webinars locally and push them to GoToWebinar when ready
- Edit webinar details with automatic sync to GoToWebinar
- Register users for webinars with instant confirmation
- View all registered attendees with their join URLs
- Delete webinars from both local database and GoToWebinar
- Track sync status (Local Only vs Synced)

## Usage Guide

### Connect to GoToWebinar

1. Open the application in your browser
2. Click "Connect to GoToWebinar" in the header
3. Authorize the application
4. You'll be redirected back and ready to use!

### Creating a Webinar

1. Click "Create New Webinar" on the home page
2. Fill in the details:
   - **Name**: The title of your webinar
   - **Description**: Detailed information about the webinar
   - **Event Date & Time**: When the webinar will occur
   - **Duration**: Length in minutes (default: 60)
3. Optionally check "Create in GoToWebinar immediately"
4. Click "Create Webinar"

### Viewing Webinar Details

1. Click "View" on any webinar in the list
2. See complete webinar information
3. View all registered attendees
4. Register new attendees directly from this page

### Editing a Webinar

1. Click "Edit" on any webinar
2. Modify the details
3. Click "Save Changes"
4. If synced with GoToWebinar, changes automatically propagate

### Syncing with GoToWebinar

**To Create in GoToWebinar:**
1. Click "Push to GTW" on any local-only webinar
2. The webinar will be created in GoToWebinar
3. Status changes to "Synced"

**To Sync Updates:**
1. Edit a synced webinar
2. Changes automatically sync when saved
3. Or manually click "Sync Changes" to force sync

### Registering Users

1. Go to the webinar detail page
2. Scroll to "Register New Attendee"
3. Enter user information:
   - First Name
   - Last Name
   - Email
4. Click "Register Attendee"
5. User receives confirmation email from GoToWebinar

### Deleting Webinars

1. Click "Delete" on any webinar
2. Confirm deletion
3. Webinar is removed from:
   - Local database
   - GoToWebinar (if synced)
   - All registrant records
