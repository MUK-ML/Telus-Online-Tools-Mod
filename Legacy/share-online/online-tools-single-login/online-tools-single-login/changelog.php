<?php
/**
* @version $Id: changelog.php 106 2014-03-13 17:13:59Z x119808 $
* @package Single Login
* Changelog
*/
defined( '_RUN' ) or die( 'Restricted access' );
?>
1. Copyright and disclaimer
---------------------------

2. Changelog
------------

Legend:

# -> Bug Fix [#bugNumber]

-------------------- Version Release [1.0] ------------------
|V 1.0.0|

11-Nov-2014 Iris
#4 Added.  Home page will list out all enabled Online Tools in the system.
#6 Added.  Admin user shall be able to modify the list of online tools in the system
#10 Added.  User shall be able to link their account to each online tool
#11 Added.  user shall be able to login to the linked online tools.

13-Nov-2014 Iris
#2 Modified.  Now account linked icon and title aligned to center of the column
#3 Modified.  Now tools information are vertically aligned to the middle of the rows.
#13 Fixed.  Unlink account system message grammar fixed.
#14 Fixed.  Link account system error message grammar fixed.

17-Nov-2014 Iris
#8 Fixed.  Now system will be able to send out password recover email via db or smtp method

20-Nov-2014 Iris
#17 Added.  Now in admin panel, admin user can add or modify user groups.  user groups can define access permissions.
#18 Added.  Now in admin panel, admin user can add or modify user account, to give custom access permissions.
#19 Modified.  Now in home page, user will only be able to see tools that they have permission to, either in user group permission, or user account permission.

09-Dec-2014 Kenny
#24 Added.  Added mailer folder within the application folder.
             1. mailer/jobs/mail_db.php: Settings in mail_db.php are specific to AWS environment.
             2. mailer/jobs/class.smtp.php: Remove parameter $extra as it wasn't declared in the function and is generating error.
             3. mailer/includes/functions.php: Renamed date_diff function to date_diff1 as it has the same name as the php build in function date_diff and cannot be redeclared again.
             4. mailer/includes/global/functions.php: Same as #3.
             5. mailer/jobs/changelog.php: For previous changelog of mailer please refer to this file.>>>>>>> .r6

28-Jan-2015 Iris
#25 Modified.  Now the login username field will take 3 to 20 characters.

19-Mar-2015 Iris
#26 Added.  Added an option to enter the tool by opening a new browser tab.

20-Mar-2015 Iris
#27 Fixed.  Now Admin System tables will show correct Users Groups count.

24-Mar-2015 Iris
#28 Modified.  Now click on enter button will open tool in new browser tab.

16-Jun-2017 Iris
#29 Modified.  app_sites_data will sort by site name by default.

07-Oct-2021 Iris
#30 Added.  Added Godaddy SSL site seal logo in footer.

24-Apr-2024 Iris
#31 Added auto user account creation logic.
#32 Added auto account linking feature
#33 Removed unlink feature
#34 Added "no access" UI notification to indicate tools without access permission

29-Apr-2024 Iris
#35 Fixed error when searching for user that does not exist.

29-Apr-2024 Iris
#36 Modified mailing script to use dynamic HOST and added workaround for SES keys secret issue on Github secrets
#37 Modified.  Disabled password change feature if user login using SSO.
#38 Modified mailing feature to push emails right away instead of waiting for cronjob to fetch in intervals
#39 Fixed javascript syntax error when user logout.

01-May-2024 Iris
#40 Modified.  Rebranded login page to match current telus.com style.
#41 Fixed password reset feature.

18-Jun-2024
#42 Modified.  SSO users will not be asked to update password.
#43 Fixed.  Fixed issue for account matching on TRP tool family.  Now with correct users table column name mapping.

17-Sep-2024
#44 Modified.  Removed GoDaddy seal in footer.
#45 Added.  Added preference control to link site sub-section based on users or groups preferences setting.

29-Oct-2024
#44 Modified.  Removed GoDaddy seal in footer.
#46 Modified.  Grab bypass SSO and bypass MFA email address from config table.

15-Nov-2024
#47 Modified.  Improved mailer script, mark failing jobs as mail_sent=2, so the script will continue to send other valid jobs.

09-Dec-2024
#48 Modified.  Destroy session and reset cookies properly when user logout
#49 Modified.  Changed "Enter Tool" logic.  Only pass access token over POST request, other information are exchanged directly against DB on server side.

18-Dec-2024
#50 Modified.  Enable HTTPOnly and Secure cookie on php.ini
#51 Modified.  Destroy old phpsessid on sessions table.  Always generate new phpsessid when user successfully logged in.

14-Jan-2025 Iris
#52 Modified.  Admin panel user form can control link/unlink user for each remote site
#53 Modified.  Admin panel user form will only allow random generated password for add/edit users.  Pattern comply to TELUS requirement.
#54 Fixed.  Account search against email address will not be case sensitive.
#55 Modified.  Disabled auto link all tools on index page.

22-Jan-2025 Iris
#56 Added.  Added CSRF token on user form.
#57 Added.  Added CSRF token on online tool site form.
#58 Added.  Added CSRF token on user group form.
#59 Added.  Added CSRF token on account profile form.
#60 Fixed.  Online Tool site form is now able to show system message.

11-Feb-2025 Iris
#64 Removed.  Removed forgot password feature on login page.
#65 Fixed.  Fixed bug on mail.php script.

12-Feb-2025 Iris
#66 Fixed.  Fixed issue where 2FA fail to push email right after user login
#67 Fixed.  Fixed issue where 2FA email body displayed broken html content.
#68 Fixed.  Changed 2FA logic.  Eliminate dependency on cookie, use session id and access token to process 2FA email authentication to prevent client modifying cookie information during 2FA.

12-Feb-2025 Iris
#69 Modified.  Temp password will be masked on UI after admin update user's password
#70 Modified.  MFA access token will only be active for 10 minutes after creation.   User will need to login again if passed 10 minutes.

13-Feb-2025 Iris
#71 Fixed.  Fixed link account function in users form.

17-Mar-2025 Iris
#72 Fixed.  Fixed site form allowing user to save a form without filling out mandatory fields.
#73 Fixed.  Fixed issue of allowing script tag being saved for site form.
#74 Fixed.  Fixed issue of preference match field does not save into db.
#75 Fixed.  Fixed issue of user form does not save online tools access selections.
#76 Modified.  Masked new password on UI after changing user account password.
#77 Fixed.  Fixed field validation pattern for user group form Descriptoin field.
#78 Fixed.  Fixed issue of user group form does not save online tools access selections.
#79 Fixed.  Fixed incorrect error prompt for Eanbled field in site form
#80 Fixed.  Added field validation in Site form Preference Match field.
#81 Fixed.  Fixed incorrect error prompt for Enabled field in site form
#82 Fixed.  Added form validation for Preference match field in site form save action on server side PHP.
#83 Fixed.  Fixed incorrect error prompt for Passcode field in server side PHP validation.
#84 Fixed.  Fixed incorrect error prompt for Single Login URL field in server side PHP validation.
#85 Fixed.  Fixed issue of PHP validation allowing mandatory fields to be empty for site form save action
#86 Fixed.  Fixed issue of site form tool name field saved with broken html entities
#87 Fixed.  Modified sanitize_input function, not to remove # character as it will break html entities
#88 Fixed.  Fixed form validation to accept numeric value for new user form Role field.
#89 Fixed.  Fixed incorrect error prompt in user form User Group field.
#90 Fixed.  Fixed incorrect error prompt for Account Enabled field.
#91 Fixed.  Fixed incorrect error prompt for Admin access field.
#92 Fixed.  Fixed incorrect error prompt for Online Tols Access selections in user form.
#93 Fixed.  Fixed field validation pattern for firstname and lastname field in user form.
#94 Fixed.  Fixed field validation pattern for Role field in user form save action on server side PHP validation.
#95 Fixed.  Fixed field validation for phone field in user form save action, where it allows more than 10 digits in PHP validation.
#96 Fixed.  Fixed incorrect error prompt for Account enabled field in user form save action on server side PHP validation.
#97 Fixed.  Fixed incorrect error prompt for User group field in user group form save action on server side PHP validation.
#98 Fixed.  Fixed incorrect error prompt for Admin access field in user group form save action on server side PHP validation.
#99 Fixed.  Fixed PHP validation pattern for firstname and lastname field in user group form save action.
#100 Fixed.  Fixed PHP validation pattern for Role field in user group form save action.
#101 Fixed.  Fixed PHP validation pattern for Group name field in user group form save action.
#102 Fixed.  Fixed incorrect error prompt in user group form save action for admin access field.
#103 Fixed.  Fixed incorrect error prompt in  user group form save action for tool access field.
#104 Fixed.  Fixed PHP validation pattern for Group name field in user group form save action.
#105 Fixed.  Fixed PHP validation for Description field in user group form save action.
#106 Fixed.  Fixed redirection location after failing PHP validation for user group form.

05-Jun-2025 Iris
#1509 Fixed.  Fixed setcookie function to enable httponly and secure flag.

19-Mar-2026 Iris
#1511 Modified.  Main page will only show site tools where user have link reference, or user group granted permission to see the tool
#1512 Removed.  Removed online tools access checkbox list in user form.

02-Apr-2026 Iris
#1516 Fixed.  Fixed bug when user enter index page without any listed tools.
#1517 Modified.  When user login, tool will check all active tools and scan for matching user account and create user reference links.

29-Apr-2026 Iris
#1519 Modified.  Disable login button during recaptcha process to prevent multiple fire.
#1520 Added functiont to allow 10 tries of recatpcha v3.  If successful, timestamp will be stored in users table to allow 30 seconds to complete login process.
ALTER TABLE `single_login`.`users` ADD COLUMN `recaptcha_expiry` TIMESTAMP NULL AFTER `mfa_expiry`; 

21-May-2026 Iris
#1522 Fix issue with load balancer losing session data on server side.

25-May-2026 Iris
#1523 Added a switch to turn on or off recaptcha check
INSERT INTO `single_login`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('check_recaptcha', '1', 'switch to turn on or off Rechaptcha check', '1'); 
#1524 Fixed error when user used invalid username to login.

25-May-2026 Iris
#1525 Modified fingerprint to work better with load-balancer and mobile ip range
#1526 Modified destroy session table function not to destroy based on fingerprint.

27-May-2026 Iris
#1527 change session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour
#1528 Added user sessions page for admin to view active user sessions

29-May-2026 Iris
#1529 Modified password change form to prevent autofill current password field.

30-May-2026 Iris
#1530 Fixed check session bugs.
#1531 Added javascript keep alive check to keep apache and load balancer warm
#1532 Fixed startupProbe, livenessProbe and readinessProbe for Kubernetes deployment to point to keepalive.php endpoint.
#1533 Modified function to capture more accurate client IP with load balancer setup.

01-Jun-2026 Iris
#1534 Modified login functions to improve security.
#1535 Added OAuth state protection in SSO login flow to prevent CSRF attack.
#1536 Added MFA attempt throttling and logout.  Enforce max of 5 attempts.

02-Jun-2026 Iris
#1537 Modified remote tool access feature to improve security.
#1538 Modified php.ini to enable strict_mode and SameSite=Lax cookie settings

03-Jun-2026 Iris
#1539 Upgraded the password encryption method from MD5 to PHP PASSWORD_DEFAULT.  Which is bcrypt in this PHP version for now.
ALTER TABLE `single_login`.`users` CHANGE `secretword` `secretword` VARCHAR(255) CHARSET utf8mb3 COLLATE utf8mb3_general_ci NULL; 
ALTER TABLE `single_login`.`users_password_recover` CHANGE `new_password` `new_password` VARCHAR(255) CHARSET utf8mb3 COLLATE utf8mb3_general_ci NULL; 
#1540 Modified user password update UI prompt not to show the last 3 characters of the new password.
#1541 Modified the UI prompt after admin modify user account password, not to show last 3 characters.
#1542 Modified code to ensure sentitive data not captured in audit table
#1543 Modified logout to work with POST+CSRF token to prevent CSRF attack on logout function.
#1544 Added login rate limiting and refined lockout policy to prevent brute-force while avoiding permanent auto-disable.
#1545 Added centralized security response headers (CSP, HSTS, frame/mime/referrer policies) in app and webservice wrappers.
#1546 Updated AccessTool origin guard to allow CSRF-validated fallback when Origin/Referer headers are stripped by proxy/browser.
#1547 Fixed AccessTool blank-page launch failures by handling redirect exceptions and supporting safe same-origin relative tool login URLs.
#1548 Added AccessTool redirect fallback page and Throwable handling to avoid blank tabs when browser/proxy drops Location redirect.

09-Jun-2026 Iris
#1549 Fixed bug where Project Charter link still show up even when user belongs to AsBuilt only group in OPC.
#1550 Added status check on all linked tools to verify whether the remote account is still active and with proper permission to the module.

11-Jun-2026 Iris
#1551 Added PLIT into user sessions page.

29-Jun-2026 Iris
#1552 Added TRPMS/RMS into user sessions page.

14-Jul-2026 Iris
#1553 Modified recaptcha check to happen before any authentication check.
#1554 Added honeypot trap to login form to prevent bot attack.
#1555 Switched PHP session storage from file-based to DB-backed using Session_Database handler.
#1557 Modified dev helm to use less resouce and remove PDB
#1558 Modified pr helm to use minimum 2 pods and reduce resource.
#1560 Modified session to use real client IP instead of gcp proxy IP.
#1561 Fixed reCAPTCHA null-safetly warning.

15-Jul-2026 Iris
#1562 Added Login tarpitting.  Delay response for 0.5 seconds for each failed login attempt to slow down brute-force attack.
#1563 Added user lockout status in user form.  Also added button to unlock the user.
#1564 Added DB-backed rate limiting for login attempts to prevent brute-force attack.  Now the system will track failed login attempts by IP address and username, and lockout the user if too many failed attempts are detected.
#1565 Modified userform to allow empty username field if user is using telus.com email address.

23-Jul-2026 Iris
#1566 Added error_log for login attempts to track failed login attempts for security auditing.

30-Jul-2026 Iris
#1567 Modified user sessions page to show color coded status for each session.
#1568 Added UI method to update application version.
#1569 Modified recaptcha bypass feature, so when the service is down or unreachable, admin can switch it off to prevent service interruption.
#1570 Added UI method to toggle recaptcha check on or off.

17-Sep-2026 Iris
#1572 Code clean up.  Remove unused files and folders.
#1573 Upgraded to bootstrap 5
#1574 Dropped bootbox plugin.

28-Sep-2026 Iris
#1575 Updated jQuery to version 4.0.0.

29-Sep-2026 Iris
#1576 Fixed incorrect error prompt in account profile password change page.
#1577 Removed admin email address from login page.
#1578 Added active sessions count for each tool in the user sessions page

01-Oct-2026 Iris
#1571 Added cascade delete for user references when deleting a user.
#1579 XSS Vulnerability fixes.
#1580 Session Fixation Vulnerability fixes
#1581 Deprecated mysql_real_escape_string fix
#1582 CSP headers properly configured with Google reCAPTCHA support
#1583 Add null safety check to dictionary word validation to prevent bypass on query failure
#1584 Remove unnecessary urldecode() from email handling
#1585 Add HttpOnly and Secure flags to application cookies
#1586 Improve sensitive data handling
#1587 Session management security fixes
#1588 API endpoint security fixes

06-Oct-2026 Iris
#1589 fixed mail scripts security
#1590 only allow super admin to change admin access for user and groups
#1591 fix XSS risk in user group form
#1592 CSRF token coverage improvement
#1593 improve password validator logic
#1594 improved index page auto scan tool users_reference logic
#1595 html escape incoming data from remote tools
#1596 improve user deletion logic.  
#1597 improve MFA security.   add 30 seconds cooldown on resend code feature
#1598 removed unsafe-inline from script-src and switched inline scripts to per-response CSP nonces
#1599 check user status on every action, so disabled user will be kicked out
#1600 add recaptcha failure counter on server side.   contribute to rate limiting defense
#1601 prevent failed attempt counter with concurrent attempt override counter value
#1602 prevent rate limiting counter racing issue which cause override written data.   
#1603 Fixed issue of no visual countdown for MFA code push period.  
#1604 Fixed issue of reset password in user form throws 500 error
#1605 Fixed issue where profile change password throws 403 error.