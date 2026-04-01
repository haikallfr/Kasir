# TODO List for Kasir System Updates

## Task 1: Sidebar Admin Updates
- [x] Reorder sidebar buttons: Kasir first, then Logout below it
- [x] Move sidebar toggle to the right side of the sidebar
- [x] Create buttons below sidebar for Kasir and Logout

## Task 2: Sidebar Toggle Repositioning
- [x] Update toggle button position from left to right

## Task 3: Kelola Akses Enhancements
- [x] Add user selection for Kasir role assignment
- [x] Allow choosing permissions for selected Kasir users
- [x] Add "Lihat Detail" button for each user to view/edit access
- [x] Update sidebar to dynamically show allowed pages based on user permissions
- [x] Create user_permissions table migration
- [x] Update Permission.php class for user-based permissions
- [x] Update kelola_akses.php UI and logic

## Database Changes
- [x] Create migration for user_permissions table

## Backend Updates
- [x] Modify Permission.php to handle user permissions
- [x] Update User.php if needed

## Testing
- [ ] Test sidebar changes
- [ ] Test permission management
- [ ] Test dynamic sidebar based on permissions
