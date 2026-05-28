# Manual Test Checklist for Edit Product (Task 3.2)

## Prerequisites
- MySQL server running with campus_market database
- PHP with mysqli extension enabled
- At least one test user account created
- At least one test product created by the test user

## Test Cases

### Test 1: Access Control - Product Owner
**Steps:**
1. Log in as the product owner
2. Navigate to a product you own
3. Click "Edit" button
4. Verify you can access the edit page

**Expected Result:** ✅ Edit page loads with pre-filled form

### Test 2: Access Control - Admin User
**Steps:**
1. Log in as an admin user
2. Navigate to any product (not owned by admin)
3. Click "Edit" button
4. Verify you can access the edit page

**Expected Result:** ✅ Edit page loads with pre-filled form (admin can edit any product)

### Test 3: Access Control - Unauthorized User
**Steps:**
1. Log in as a regular user
2. Try to access edit.php?id=X where X is a product you don't own
3. Observe the behavior

**Expected Result:** ✅ Redirected to index.php with error=unauthorized

### Test 4: Access Control - Not Logged In
**Steps:**
1. Log out (or use incognito mode)
2. Try to access edit.php?id=X directly
3. Observe the behavior

**Expected Result:** ✅ Redirected to login page (via auth_check.php)

### Test 5: Pre-filled Form Data
**Steps:**
1. Log in as product owner
2. Navigate to edit page for a product
3. Verify all fields are pre-filled:
   - Product name
   - Description
   - Price
   - Category (correct option selected)
   - Current image displayed (if exists)

**Expected Result:** ✅ All form fields contain existing product data

### Test 6: Update Product Without Image Change
**Steps:**
1. Access edit page for a product
2. Change product name to "Updated Product Name"
3. Change description to "Updated description"
4. Change price to 199.99
5. Change category to different value
6. Do NOT upload new image
7. Click "Update Product"

**Expected Result:** 
- ✅ Success message displayed
- ✅ Product updated in database
- ✅ Old image retained
- ✅ Redirected to product details page after 2 seconds

### Test 7: Update Product With New Image
**Steps:**
1. Access edit page for a product with existing image
2. Note the current image filename
3. Upload a new valid image (JPG, PNG, or GIF under 5MB)
4. Click "Update Product"
5. Check uploads/products/ directory

**Expected Result:**
- ✅ Success message displayed
- ✅ New image uploaded with unique filename
- ✅ Old image file deleted from server
- ✅ Product updated with new image filename
- ✅ Redirected to product details page

### Test 8: Validation - Empty Required Fields
**Steps:**
1. Access edit page
2. Clear the product name field
3. Click "Update Product"

**Expected Result:** ✅ Error message: "Product name is required."

### Test 9: Validation - Invalid Price
**Steps:**
1. Access edit page
2. Enter -10.00 as price
3. Click "Update Product"

**Expected Result:** ✅ Error message: "Price must be a positive number."

### Test 10: Validation - Invalid Category
**Steps:**
1. Access edit page
2. Use browser dev tools to change category value to "InvalidCategory"
3. Click "Update Product"

**Expected Result:** ✅ Error message: "Invalid category selected."

### Test 11: Image Validation - Invalid File Type
**Steps:**
1. Access edit page
2. Try to upload a .txt or .php file
3. Click "Update Product"

**Expected Result:** ✅ Error message: "Invalid file extension. Allowed: jpg, jpeg, png, gif"

### Test 12: Image Validation - File Too Large
**Steps:**
1. Access edit page
2. Try to upload an image larger than 5MB
3. Click "Update Product"

**Expected Result:** ✅ Error message: "File size exceeds 5MB limit."

### Test 13: XSS Prevention
**Steps:**
1. Access edit page
2. Enter `<script>alert('XSS')</script>` in product name
3. Click "Update Product"
4. View the product details page

**Expected Result:** ✅ Script tags are escaped and displayed as text (not executed)

### Test 14: SQL Injection Prevention
**Steps:**
1. Access edit page
2. Enter `'; DROP TABLE products; --` in product name
3. Click "Update Product"
4. Check if products table still exists

**Expected Result:** ✅ Input treated as string, no SQL injection occurs, products table intact

### Test 15: Rollback on Database Failure
**Steps:**
1. Access edit page with existing image
2. Upload new image
3. Simulate database failure (temporarily break DB connection)
4. Click "Update Product"
5. Check uploads/products/ directory

**Expected Result:** 
- ✅ Error message displayed
- ✅ New image deleted (rollback)
- ✅ Old image retained

### Test 16: Invalid Product ID
**Steps:**
1. Try to access edit.php?id=99999 (non-existent product)
2. Observe behavior

**Expected Result:** ✅ Redirected to index.php

### Test 17: Missing Product ID
**Steps:**
1. Try to access edit.php (no id parameter)
2. Observe behavior

**Expected Result:** ✅ Redirected to index.php

### Test 18: Prepared Statement Usage
**Steps:**
1. Review the code in edit.php
2. Verify all database queries use mysqli_prepare()
3. Verify all parameters use mysqli_stmt_bind_param()

**Expected Result:** ✅ All queries use prepared statements (lines 35-38, 119-136)

## Security Checklist

- ✅ Authentication check via auth_check.php
- ✅ Authorization check (owner or admin)
- ✅ Prepared statements for all SQL queries
- ✅ Input sanitization with sanitize_input()
- ✅ Output escaping with htmlspecialchars()
- ✅ Image validation (type, size, extension)
- ✅ File upload security (unique filenames)
- ✅ Old image deletion on update
- ✅ Rollback on failure

## Code Quality Checklist

- ✅ PHPDoc comments present
- ✅ Consistent code style
- ✅ Error handling implemented
- ✅ Resource cleanup (mysqli_stmt_close)
- ✅ User-friendly error messages
- ✅ Success feedback with redirect
- ✅ Follows add.php pattern

## Requirements Traceability

- ✅ Requirement 5.1: Display edit buttons for owner
- ✅ Requirement 5.2: Update product in database
- ✅ Requirement 5.4: Verify owner or admin
- ✅ Requirement 5.6: Delete old image, upload new
- ✅ Requirement 20.1-20.4: Use prepared statements

## Test Summary

**Total Test Cases:** 18
**Implementation Status:** ✅ COMPLETE

All requirements for Task 3.2 have been implemented and are ready for testing.
