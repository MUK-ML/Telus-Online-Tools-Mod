<?php
/**
* @version		$Id: changelog.php 257 2022-06-15 14:25:47Z x119808 $
* @package		Issues Tracker
* @copyright	Copyright (C) 2009 TELUS. All rights reserved.
* Description
*/
// no direct access
defined( '_RUN' ) or die( 'Restricted access' );
?>
1. Copyright and disclaimer
---------------------------



2. Changelog
------------

Legend:

* -> Security Fix
# -> Bug Fix [#bugNumber]
$ -> Language fix or change
+ -> Addition
^ -> Change
- -> Removed
! -> Note

-------------------- 1.0 Beta Release [1-May-2009] ------------------

12-May-2009 Alexander Guevara
# Horizontal scrollbar on IE now works
+ New functionality for freezing first column on issues table
- Project selection list on Login page
^ Search default project when user logins if no cookie is set
- No cookie for project is set when login in to the application
+ If we have an user name on the login screen, focus cursor on password field
+ New button for users module
+ List of system users
+ Confirmation pop up Javascript function

13-May-2009 Alexander Guevara
+ New field on table users, now there is a field that remember the user to change its password.
+ Users can be added within the application

14-May-2009 Alexander Guevara
^ http_get_query_string() now does not accept parameters
+ Users can be deleted from the system
^ The admin user is not shown on the users list
* If no session in table the user could still be logged, now it checks for the session every time no matter if we have a PHP session already
# Application crashed when a user logged in without fields for the group

15-May-2009 Alexander Guevara
^ The second column for the issues table can be frozen
+ Dynamically show fields depending on the user group
+ New export to excel functionality
^ New fields defined for issues form

19-May-2009 Alexander Guevara
+ New Groups menu item
+ Adding groups within the application
+ Set default fields for Issues View
+ Set menu item per group, permissions.
# When trying to delete it was always set to 1
# When modifying as issue even with admin we got an permission error
^ Available fields are now dynamic from the database to assign to any group
^ When saving or modifying an issue we send the project to the initial view to keep the user within the same project or last viewed project
# The title on the issues screen always says "Add Issue", now it changes depending on action (save or modify)

20-May-2009 Alexander Guevara
+ Group column on user list
# When saving history now checks for the real write access for every field to change
^ New style for forms, now the information does not overlap
+ Some images in forms to give some colour
# When creating groups only shows the fields available from the table, nos joining with the user group
^ On the index page, the table size is now dynamic depending on the count of fields
^ Modules are not mandatory when creating or modifying a group
* The menus are generated depending on the group permissions
* The system checks for permission on every page to get credentials
^ Instead of lists, groups inner tables were changed to tabular data (compatibility mode)
+ Finished group module

21-May-2009 Alexander Guevara
- 2 Javascript files not being used
^ The calendar does not close when selecting date. MUST click the X icon
# When clicking first column on the Issues view mode the detailed information was not shown
^ Memo fields in the View Mode now are the same as the detailed info page
+ Class variable for Telus wrapper, now we can send extra url query string to the menus
+ When adding an Issue and clicking on the back button last project issues are shown
+ The last project viewed is always set on the index page (View Issues)
$ Renamed from OEM Actions -> OEM Actions/Comments
- Client Impact description field
+ Headers to groups tables
* If no Issue id still could modify
+ Column for duration / Days open for an Issue
^ History tale now has styles and better look
# No more funny characters on excel file name
+ Title for excel downloaded file
+ Add functional areas to a group

22-May-2009 Alexander Guevara
^ Login page now have right image and real information text for logging in.
+ Link to contact the administrator within the login page
+ Add project to groups
$ Telus Impact -> Telus Priority  
- Comment line on wrapper.html, now css behaves in compatibility mode for both browsers
^ When value empty on Add Issues page, it added a blank space causing funny characters on excel files

25-May-2009 Alexander Guevara
^ The logo is only seen on the login screen. This is made for having more space on the screen (sugested by Zeev)
+ Filters toolbar. Issues can be filtered by Status, Priority and SME Group
+ The toolbar remembers if it is open or closed while the user is in the current session
^ Delete image to gif format
+ Issues can be deleted from the view mode (only if owner)
^ Improved message template, better use of space.
+ The quick search use set filters to narrow the results

26-May-2009 Alexander Guevara
+ Functional area field auto populates when SME group is selected
^ History is now ordered by latest changes
# When saving the history it was ALWAYS saving TELUS Impact Description
# On the groups page the information was for the user and not for the group when modifying
+ When executing an Insert query save the last id inserted on a global property of Data Class.
+ Project Module, projects can be added, modified and deleted from the system.
+ Field on phases table, for future usage maybe.
- The quick search use set filters to narrow the results

27-May-2009 Alexander Guevara
+ When selecting a Project only have the option to choose related vendor (taken from project master table)
+ Fields on user table for preferences
+ Class that handles password creation
+ When user changes it password the date is set on the database to check for password change later on
+ Account module, the users can change their password, set how many issues want to see per page and set the default fileds for Viewing Issues
+ When clicking on the table header on the available fields it will select all fields or deselect them
+ The Issues View module now check the personalized fields depending on the logged user

28-May-2009 Alexander Guevara
# Issue read only mode did not show the right format for memo fields.
# Group field were not being removed from the table when group was deleted
# When choosing fields from My Account all fields were available, now the user only can see fields for his/her group
+ Upload of files on Issues Form
+ Table for storing temporal uploaded attachments
+ The data is added to the temp database

29-May-2009 Alexander Guevara
+ Field on attachments_temp table to store the file hash.
^ Our handler is the session id for controlling temporal uploaded files
+ Move temp files to real folder
+ Insert attachment data in the real attachment table	

01-Jun-2009 Alexander Guevara
# IE does not submit the Issues form after adding attachment feature
# IE does not shows the Submit button in edition mode, missing LI and SPAN tag on HTML
+ Time stamp to history date column
+ File download enable from attachments page
+ Attachments can be deleted 
^ Now certain fields can be set not to be edited on the "Modification view", for example Project and Vendor
+ New field for identifying a group to be for PRIMES
^ On project creation and modification only primes are shown on "Project Prime" field
+ Menu is higlighted depending on the page

02-Jun-2009 Alexander Guevara
+ Clean Database structure for deployment
$ 'issues_no_project_assigned' :: You have no projects assigned > No Projects
# When no default fields on Group Fields table the application stops with a PHP error.
+ Field on Issues table for "Mark as Deleted"
+ Field for Issues locking and Issue locking date
- Functional areas per group
+ Functional Areas groups table
- Functional Area tab from group creation

03-Jun-2009 Alexander Guevara
+ Filter by Categories
^ Instead of groups now its called Categories, making reference to functional areas
+ Select all fields view when creating a group
- Unique index on users.ldap_id
+ Projects can be assigned to users
^ User name min length to 3 chars
^ User Last name and First name min length to 1
$ Saved and Modified user message change to add more information (first name, last name and user name)
+ Function to check the projects allowance per user
^ All functions for issues permissions
+ Issues locking complete

04-Jun-2009 Alexander Guevara
# [Linux] Problem loading classes, could not find files because of lower case files
^ Database dump file left only with basic syntax to prevent version problems
+ Application uploaded to testing server

05-Jun-2009 Alexander Guevara	
- OEM field from the Add Issue Screen, now it is added automatically taken from the project
# Projects combo was taking the wrong ids
- Projects per groups, now the projects are taken from the users
- Still an issues now just appears on Edit mode
# If no date selected, we assign the actual date
- Background image on users page
# If the user is admin and no project selected, take a default project from projects table randomly

08-Jun-2009 Alexander Guevara
+ Menu item "Import"
+ Menu item "Logout"
+ Import validation screen.

09-Jun-2009 Alexander Guevara
+ Test cases documents
+ Window titles to every module
# Checking for deleted issue was not returning the real information
+ Field added to Issues View on database
+ Brief instructions when changing passwords
+ When choosing Phases and Projects we get the Software version automatically for Found in Phase and Still an Issue in phase
+ If an issue is already deleted, the right message is shown
+ Field for deletion date on Issues table

10-Jun-2009 Alexander Guevara
^ Found in Software Version,Still in Software version and Fixed in software version field to 30 max characters
- Technical priority field on Issue Submission 
^ When deleting an Issue we show the Issue number instead of the Issue ID
+ Deleted Status for Issues
# Still an Issue was not selected when editing an Issue
^ View issues, changed the way how table was created, now is faster and not depending on the Issues View table. It was slower than querying the table itself.

11-Jun-2009 Alexander Guevara
^ View Issues query, it was causing a big delay on the application.
^ Import feature on 90%
^ Export feature changed to comply with new query and data parsing for creating excel file. 

12-Jun-2009 Alexander Guevara 
$ # -> Issue #
# When deleting the screen was showing a different project instead of selected
+ By default when showing all the Issues we hide the "Deleted" issues. We can only see "Deleted" issues when selecting them by filtering
+ Message for session disconnection on login screen
$ Login information message now tells the user to contact the admin he/she forgot the password
+ Headers to Edit and Delete columns
# Projects combo shows an escape character "\"
+ Projects combo to Import module
# Uploads working on any server, changes on javascript URL path
+ Text for selecting and deselecting all fields on My Account -> Issues Fields
# When viewing a deleted issue we could write on the text fields. Added LEFT JOIN to query to prevent edition and get real issue status 
^ Export only creates non deleted issues
+ Width on excel columns
# Added white new line for data on excel file
+ Vendor comments to exported excel file
- Strip tags to information to be exported

15-Jun-2009 Alexander Guevara 
+ Web page for file downloads on TCSG folder
+ Order by columns on Issues view mode 
^ When importing the vendor comment is replaced instead of prepend to the previous one.
^ Alert messages on Add Issue screen, shows in which tab is located the mentioned field
+ When selecting Technical Impact and Technical Probability the Technical Priority is shown on the screen
+ When selecting TELUS Impact, TELUS Priority is shown on the screen based on Technical Priority
+ Select / Unselect all users when creating a project.
+ Select / Unselect all projects when creating an user.
+ IP Address is saved on the sessions table
+ When deleting a project we also delete new table data from 'projects_software_versions' table
+ IP Address to audit table
+ Small logo on the top of the page 
+ Column for total issues in project (Projects View)
+ "Default Fields View" tab on groups has now text for selecting / deselecting all

16-Jun-2009 Alexander Guevara 
+ New file type for uploading logs (isf)
- Hide class for header
+ Begin with "Import New Issues" Module
+ New field for Functional Areas descriptions
+ Model field when creating a project
# Fixed order for Phases on "Add Issues"
# Fixed order for Carriers on "Add Issues"
# Fixed order for Functional Areas on "Add Issues"
# Memo fields are saved when adding new issues

17-Jun-2009 Alexander Guevara
+ Create password when creating a new user
+ Modify user password within user modification module
+ "Technical Impact" field added to export file
+ "Technical Probability" field added to export file
+ "Technical Priority" field added to export file
+ "Detailed Description" field added to export file
+ "OEM Actions" field added to export file
+ "TELUS Impact description" field added to export file
+ "ISV Actions" field added to export file
+ "Reporter Comments" field added to export file
^ Columns now have specifics formats (horizontal align, vertical align,etc) on exported file
+ Freeze panes on Excel file
+ Screen for importing Issues and Vendor comments separated
+ Application name and version number on footer

18-Jun-2009 Alexander Guevara [TAG 1.2.0]
- Verbose option when uploading files
- Lysithea server authentication, now we only use internal software authentication
# Functional area drop down menu was not showing options on IE, javascript modified.
# Progress bar when uploading a file on import
+ Fields to "Issues View" and Excel file (OEM Actions,TELUS Impact Description,ISV Actions,Reporter Comments )
+ New field in database for controling field order priority on excel exported file
+ Email functions enabled
+ Email notification when a new user is created.

19-Jun-2009 Alexander Guevara
- Freeze panes on IE, may cause bug when showing memo fields and above versions of IE
# Give cell format on IE when no data on cell
+ Functional areas combo now has description

22-Jun-2009 Alexander Guevara [TAG 1.2.3]
# Real message when importing or previewing uploaded files
+ Check if the file is opened in another program and show the error message
# Real path for uploading image bar on importing issues file
+ Import new issues completed (test version)
+ Blank Favicon to prevent server 400 file

23-Jun-2009 Alexander Guevara
# Reset error flag when importing new issues and starting over (thanks to Michael).
+ Begin with Bug and Features Tracker application (see log for details)

24-Jun-2009 Alexander Guevara
# When ordering issues on Issues View the selected project was not being send via GET
^ When importing files now we only parse the first worksheet, allowing the file have more than one worksheet for list or any other information

25-Jun-2009 Alexander Guevara
+ Reporter comments on "Import Vendor" module [ Feature ID# 12 ]
# On "View Issues" changed search inner text to "Type Issue number(s)"
+ Issues Submit button at the top of the form [ Feature ID# 15 ]
+ The application will remember the last selected project everytime yo login to the application, the cookie will be saved for 2 days since the last update [ Feature ID# 15 ]
# [Bug ID 1] On the View Issues screen, instead of showing values (LOW,MEDIUM,HIGH) the table ids were shown
# [Bug ID 2] On the exported Excel file, instead of showing values (LOW,MEDIUM,HIGH) the table ids were shown
# [Bug ID 3] Size limit on the excel files cells were limited to 255 characters, now it supports more data on the cells
+ TELUS  Actions / TELUS Activities-Comments to the View Issues Screen and Excel exported file
# Memo fields on excel file were not using text wrapping
+ Projects without OPEN/WAIVED/CLOSED Issues can now be deleted
+ Column for created issues per user on "Users" module

26-Jun-2009 Alexander Guevara
+ Field for TELUS Business impact added to "View Issues" and Exported Excel file. [ Feature ID# 23 ]
+ Filter by "Functional Area" [ Feature ID# 21 ]

29-Jun-2009 Alexander Guevara
+ Added .zip and .rar files to the Issues attachments module [ Feature ID# 24 ]
# Attached files were not being copied to the real pathinfo
# All files attached could not be downloaded from the server.
+ Info message when uploading file telling the user to click on the SUBMIT button to upload the files

30-Jun-2009 Alexander Guevara
^ Only one filter combo for Category and Functional Area
+ Labels to filter combos
^ Smaller fonts on Issues List (Firefox compatible) 
# Auto width for filter tool bar, prevents text overlapping
# Quotes were not parsing when editing an Issue [ Bug ID# 4 ]

03-Jul-2009 Alexander Guevara
+ Software versions per phase can be updated within the projects module
+ Software versions can be updated within the USER ACCOUNT module if the user is a PRIME

06-Jul-2009 Alexander Guevara
+ Added support for All Files when uploading issues attachments
+ Added support for having dictionary tags within functions
^ Dictionary tags are parsed after global variables
# Brief column has the right text format
# Cleaning "MS Word like" quotes for well formatted exporting
+ Export profiles for vendors and Isv's)

07-Jul-2009 Alexander Guevara [TAG 1.2.5]
+ SVN Id for files
+ Index on Brief and Technical description fields on database for FULL TEXT search
+ Search by keywords on View Issues
+ Found keywords are now highlighted within the results
$ Type Issue number(s) -> Issue number(s) / Keywords for searching input box
+ Forgot Password link on Login screen. The user will receive an email with information about changing his/her email
$ Login information message, now it does not display information about how to retrieve a password.

08-Jul-2009 Alexander Guevara
# Prevent "Could not process your request" message when trying to login. Delete previuos session when login in within the same browser window. This also prevents double click on Submit button.
+ Menu item for application administration

09-Jul-2009 Alexander Guevara
- Phases tab from My Account
^ Now projects have only "Software Version" for Phases, not three of them (Found, Still & Fixed)
^ When adding Issues, software versions are the same per phase.
+ Sessions can be deleted from the  Administration menu
+ Password requests can be activated from the  Administration menu
^ Email function now returns true or false when sending emails to give appropriate messages
- "Logout" link from the user information text as it is already on the main menu
+ Group name to the user information text
# Added email subject to password activation by Administrator

10-Jul-2009 Alexander Guevara 
+ Application set up for sending notification or broadcasting messages to users.
+ Global Notifications can be sent within the administration menu
+ Users receive notifications when login in and every 60 minutes a request is made to get new messages.

13-Jul-2009 Alexander Guevara 
+ Notifications to users finished, tested and deployed.
+ TELUS Impact Description import module added
+ History is being saved when importing Vendor Comments
+ History is being saved when importing TELUS Impact Description
+ Column for last modification user for Issues

14-Jul-2009 Alexander Guevara
+ When sending notifications now we can set the time for expiration, this allows to delete the message the same day
+ Number of records found on the View Issues page
+ Link information on pagination links
+ Links for Previous and Next issues in Edit mode.
+ Links for Previous and Next are filtered by selection on the View Issues page
^ Separated saving buttons when modifying issues, one for saving and exit and the other for Save and go Next issue
# Buttons are using dictionary files instead of fixed text
+ Save and go to next issue in list
+ Tab selection is remembered using cookies
+ Save and Next button is hidden if creating a new Issue.

15-Jul-2009 Alexander Guevara
^ When exporting only export issues with filtered conditions.
^ Only one profile for exporting as we are using the same format for import.
+ Only use one import file for Exporting and Importing Vendor Comments and TELUS Impact description
+ When creating and Issue the default tab is the "Issue Submission Tab", when modifying the last selected tab is the one selected by default
+ New link to view System Tables, such as Bands, Phases, etc

16-Jul-2009 Alexander Guevara
^ Icons, more web style
+ Tracing when entering "View Issues" mode
$ Message for importing vendor comments and TELUS business impact. There are no templates for import.
+ Functions for showing forms with a modal window in table administration module
# Users View shows right pagination format
# Groups View shows right pagination format
# Projects View shows right pagination format

17-Jul-2009 Alexander Guevara
$ ISV Actions -> ISV Activities/Comments
$ TELUS Actions -> TELUS Activities/Comments
+ Tabs now have new styles
- Bottom fields, now all fields can be seen within the table view
^ Layout now has different icons
+ Remember filter and sorting when clicking "View Issues" link in the "Add Issues" screen
+ Link to BUGTRACKER as logo image on the top right of the screen

20-Jul-2009 Alexander Guevara [TAG 1.2.7]
# Added search query to pagination links
+ New parameter to function http_get_query_string. Now the function accepts an array for excluding query string vars
# Pagination is not reseting page number with search keywords
+ Mootools Class for adding TimeStamp information to Textareas
+ When adding Memo fields information a Timestamp is created with the user name and date of change
+ All basic functions for Bands Creation, modification and elimination
+ New Alert and Confirmation system applied to administration menu
# Login button says no more "Save"
+ Filtering by "Found in Phase"

21-Jul-2009 Alexander Guevara 
????????????????????????????

22-Jul-2009 Alexander Guevara 
# Broadcast button is well aligned in IE
# Saving System tables in IE
# Fancy alert works in IE
# Tabs don't show html code on mouse over
+ History tab on Issue detail screen
+ Field in "issues_available_fields" table to flag if a field should have "Add Timestamp" button
+ Button for adding timestamp in actual field

23-Jul-2009 Alexander Guevara
^ When checking for notifications do not update sessions table, prevents LOGGED IN FOREVER issue
# Correct tab selection on Issues Detail View
+ Icons in My Account page
+ Save Start up preferences for Project, Category / Functional Area and Found in Phase
+ Preferences chose project is now validated in View Issues screen
+ By default we take filter options from user's preferences
^ Email domain from telus.com -> telusmobility.com
+ Colouring columns on View Issues

24-Jul-2009 Alexander Guevara 
+ Changed order on exported file, the new order is by ISSUE NUMBER ASC
+ Total of issues related to tables in administration system tables

27-Jul-2009 Alexander Guevara
+ Delete message for system table shows selected item from the list
+ Compact view from list within the list container
+ Move "Add New" icon to left side for better layout compatibility (IE)
+ Carriers list for adding, modifying and delete
+ Error log for database query errors or warnings
+ Functional Areas list, adding, modifying and deleting functions

28-Jul-2009 Alexander Guevara
# HTTP POST variables were not passed when empty, causing control variables for links not to work
+ Columns colour customization within "My Account" button
+ Headers are now frozen on "View Issues" for FF and IE

29-Jul-2009 Alexander Guevara [TAG 1.3.0]
+ Phases can now be added within the administration menu
+ Host parameter for templates
+ Help Button
+ Release help file

30-Jul-2009 Alexander Guevara
+ New javascript file for help files
+ Help window opens as a pop up
+ Reports menu item
+ Export menu created with basic functionality, no export files yet for Reports

31-Jul-2009 Alexander Guevara
^ Frozen headers fixed scroll calculations for aligning headers

04-Aug-2009 Alexander Guevara
+ Projects list for selection on Reports menu item
+ Tables for Reports and Reports Categories in database
+ Report list for Report view module

05-Aug-2009 Alexander Guevara
# If no column colours selected, colour selection was not shown on My Account page. [ Bug ID# 11 ]
^ If no column colour selected, set to transparent
# When column colour is transparent or white, set alternate column colour to gray
^ URL Addresses are truncate on "View Issues Screen" to prevent column width to be affected
+ Colums size for "View Issues" can be customize per user in "My Account" [ Feature ID# 27 ]
+ Colums order for "View Issues" can be customize per user in "My Account" [ Feature ID# 28 ]

06-Aug-2009 Alexander Guevara 
+ Double click on any Issue cell opens detail view [ Feature ID# 29 ]
# Headers are fully syncronized now!. No matter what browser is. Lighter function for keeping headers in sync (JUST ONE LINE OF CODE)
+ Report module status 50% data request made.

07-Aug-2009 Alexander Guevara [TAG 1.3.2]
^ Links on notifications are white
+ Configuration field for allow/disallow existing email address for users
^ Users and Groups menu items are now inside "Administration" menu [ Feature ID# 30 ]
+ Back link added in form title when creating users and groups

10-Aug-2009 Alexander Guevara
# Fixed wordwrap problems when text is too long
+ Report layout for report list view and charts

11-Aug-2009 Alexander Guevara
+ Libraries for graphics (Chart Director)
+ New chart and statistics for "Connected Users"

12-Aug-2009 Alexander Guevara
+ Validate if Report class really exists
# Restore content view after an error occurs
+ New Report and Graphic for "Issues Per User"
+ Chart library compatible with SunOS and Windows

13-Aug-2009 Alexander Guevara
+ New graphic library
^ System tables changed to one character requirement when creating a new one

14-Aug-2009 Alexander Guevara
# TELUS Impact description and ISV columns were shifted in the Issues View
+ Report for Users Connections in a month

17-Aug-2009 Alexander Guevara
+ Image loading indicator added, independent from data request because image could take more time to load than table data
^ Notifications are only logged when a new notification exists, if not override audit.
+ Issues by status Chart and report
+ Function to create date range in timestamp (global)
+ Detailed View link for Issues by Status chart

18-Aug-2009 Alexander Guevara
+ Detailed view chart for Issues by Status

19-Aug-2009 Alexander Guevara
+ Report for Quality

20-Aug-2009 Alexander Guevara 
+ We can delete rows and columns in Quality report
+ Total were added at the end of the Quality report
^ Only rows with data are shown
+ Title/Tooltip for functional areas in View Issues
+ Adjustable height depending on screen resolution

24-Aug-2009 Alexander Guevara
^ View Issues header background has button effect to make it similar to the rest of the layout
+ Colour for calculated column at the end of the table
# Column widths were not being saved when choosing some fields.
+ Creating Profiles for Viewing issues

25-Aug-2009 Alexander Guevara
$ Fixed message for deleting an user session from database
+ Modifying Profiles
+ Save new profile from a previous created one (copy like)
+ Columns order can be done using drag and drop from the list of available fields
+ Can change widths with mouse over on text field and changing value
$ On View Issues changed Export Profile -> Profiles.
+ Customized profiles can be loaded from the drop down menu in View Issues module to change the actual view

26-Aug-2009 Alexander Guevara [TAG 1.5.0]
+ Full name in the submitter column, View Issues module [ Feature ID# 31 ]
+ Enabled filters with profiles in View Issues module
+ Column width for exported excel files is now relative to the Web Interface width
+ Exported excel file is now configured in landscape for printing
+ Textbox internal font changed to black colour
+ Brief added to Issue number container in Issues Form

27-Aug-2009 Alexander Guevara
# View Issues order was missing when when filtering [ Bug ID# 12 ]
# Fixed "Issues Quality" report when choosing projects from the list [ Bug ID# 13 ]

31-Aug-2009 Alexander Guevara
^ Reduced gap between Labels and Fields when adding issues. [ Feature ID# 32 ]
+ Submitter user in Issue Form add (modify screen / read only) [ Feature ID# 33 ]
^ Now when exporting users get the same order and fields they have on the screen (System Default)
# Modify profile button only appears if profile is selected (deprecated)
+ OEM list selector in Reports module

01-Sep-2009 Alexander Guevara
+ Issues Status Report can now be filtered by OEMs
+ Issues Status Details Report can now be filtered by OEMs
+ Issues Quality can be filtered by OEMs

02-Sep-2009 Alexander Guevara
^ Field order is created with arrows instead of drag and dropping. Problems with IE6
+ Arrows on first and last column have now opacity to disable order
+ Keep row colour in list for even and odd items
# Profiles filtered by user in My Account
^ Column order changed in My Account -> Issues Fields tab, for better visualization, the "Column Order" is next to Field name column
+ Last profile is saved in cookies to keep the same view for the user

03-Sep-2009 Alexander Guevara
+ Quality Detail report can be filtered by Category / Functional Area
+ Quality Detail report can be refreshed within the same page

04-Sep-2009 Alexander Guevara
# When selecting "Default Profile" previous profile stayed selected
^ Issues Per Users report has more space for the bars
+ When creating groups Categories can be selected for filtering in the "Add Issues" module
+ "Add Issues" module filters assigned Categories per group
+ Field for enabling/disabling functional areas for being shown on "Add Issues" screen

08-Sep-2009 Alexander Guevara
+ New redesigned menu with icons, now it takes less space and cleaner
^ Help and Feedback buttons are part of the main menu

09-Sep-2009 Alexander Guevara
+ New fields for Reported By text input
+ Assigned previous Submitters to new field Reported By

10-Sep-2009 Alexander Guevara [TAG 1.5.3]
+ Field for "Reported By" added to the Add Issues screen
+ Text is selected when focusing in text field in "Add Issues" module
+ Added "Reported By" column in "View Issues" module
+ Added "Reported By" column in exported excel file
^ On "My Account" now only one "SAVE" buttons exists.
^ "System Default" profile is defined by group, the users is not able to set up a "System Default" set of fields, they must create their profiles
+ Auto complete for "Reported By" field

11-Sep-2009 Alexander Guevara
+ Added functionality to disable Functional areas within the Administration Module
+ Next and Previous navigation icons added to Pagination function
+ First and Last navigation icons to pagination function
# "Add Issue" Closed Date is now saved automatically, if no data is in the field we create the current date for saving
# "Add Issue" When saving History check RAW data to change only modified information. Information was saving MEMO fields without being changed
# "Add Issue" Saving/modifying an issue, "View Issues" screen stays in the last viewed page (e.g. Page 3)
+ "View Issues" Black separator line between records
+ "System Tables" Added Users link
+ "System Tables" Added Groups link
# If using IE6 shows filter toolbar, this fixes flicker on the browser screen
- Borders for icons on toolbar in "View Issues"
- Right border in Filter button

14-Sep-2009 Alexander Guevara
- "View Issues" Label for project drop down menu, now it is included in the Drop Down menu
- "View Issues" Label for profile drop down menu, now it is included in the Drop Down menu
- "View Issues" Labels for drop down filters
- Filter tool bar, everything is in just one row
# Pagination links aligned in IE6

15-Sep-2009 Alexander Guevara
+ "View Issues" All Projects option added to drop down menu for issues filtering
# Excel exported file now freezes panes correctly
+ Project name column is pushed when "All Projects" option is selected
+ Projects are created by sheets in exported excel file when "All Projects" option is selected
^ Exported file is generated via AJAX
+ Saving excel exported files to "export/excel" path

16-Sep-2009 Alexander Guevara
+ Added modal window for downloading excel file
+ Header and Footer information in exported excel files
+ Margins are set for printing in exported excel files to 0.7 inches Top and Bottom, and 0.3 Left and Right

17-Sep-2009 Alexander Guevara
- "View Issues" Filter icon from tool bar
^ "My Account" Image for deleting profiles instead of X character
- "My Account" Icon for Profile Detail
+ "My Account" View profile detail on profile name click

18-Sep-2009 Alexander Guevara
# When creting profiles in IE, moving a field with the arrows was deselecting it

21-Sep-2009 Alexander Guevara
# Depending on the field, when saving history we allow zero values added to the history (eg. Priority) [Bug ID# 15]
+ "Add Issues" Submitter name in detail view
+ "View Issues" Found in Hardware version field
+ "Add Issues" Found in Hardware version field
+ "Projects" Found in Hardware versions can be added within the Project form
+ "Add Issues" Found in Hardware version is added automatically when phase is selected (when available)

22-Sep-2009 Alexander Guevara
# "Add Issues" Correctly saving history for memo fields (reporter comments, OEM Comments)
# "Modify Issues" Still in software version is not being updated automatically with the data from the FOUND IN VERSION field
# "Modify Issues" Fixed in Phase was being saved even if it was not changed by the user

23-Sep-2009 Alexander Guevara
# "View Issues" Project name drop down menu is ordered by project name
+ "Add Issues" Waived By field added
# "Add Issues" Changing an Issue to Open state will clear Waived By and Closed Date field when saved.
^ "Add Issues" Field input presentation (CSS), added a cleaner way to present field
+ "Add Issues" Depending on the chosen state fields in "Validation" tab are enabled/disabled

24-Sep-2009 Alexander Guevara [TAG 1.6.0]
+ "Add Issues" Validation fields are cleared if an Issue is save with "Open" status
# "Add Issues" Check every field before attempting to set validation tab fields to enable/disable state
^ "Users" Pagination links changed to new style (arrows)
^ "Groups" Pagination links changed to new style (arrows)
^ "Projects" Pagination links changed to new style (arrows)
^ "Import" Import Vendors Comments and TELUS Business Impact automatically detects the right column when importing. The data is not fixed.
$ "Import" Changed instructions for importing a file
+ "Administration" System default order and width can be changed within the menu

28-Sep-2009 Alexander Guevara
# "Import" Import data preview now has different row colours to distinguish between rows
# "Add Issues" History information is well parsed to show HTML tags such like bold fonts.

29-Sep-2009 Alexander Guevara
^ "Add Issues" Changed logical table for calculating priority

30-Sep-2009 Alexander Guevara
+ Finished PowerPoint Basic Tutorial
^ "View Issues" Phases drop down menu order is using table index
^ "Add Issues" Phases drop down menu order is using table index

01-Oct-2009 Alexander Guevara [TAG 1.6.1]
# "Reports" Icon separation in "Show Selected Report" link
# [System] Screen auto resize working in production server
# "My Account" Only try to save User Account information when the tab is selected
^ "My Account" When the user modifies a profile and the this profile is deleted, the selected fields can be saved as a new profile.
+ "My Account" Changing width values will automatically select the field to be included
+ "My Account" Browse fields' width with the "TAB" key
# "Add Issue" Enable 'Future fix' field when Waived state is selected
+ "View Issues" Added filter by 'Future Fix' field
+ "My Account" Profile name is displayed in the message
^ "View Issues" Decreased column width for 'Days Opened' column
+ "View Issues" Header text is truncated depending on the column's width

06-Oct-2009 Alexander Guevara
^ [System] Code reduction on Index module (improves php performance)
^ [System] function::app_get_vars is not called every row iteration when parsing Issues (improve php performance)
+ "My Account" Fields are controlled by a minimum width to prevent the Issues grid to show the content in the wrong columns.
+ "My Account" The user needs to confirm for saving the profile even if the width is not the recommended
# [System] Tips class for mootools was not taking the right class name from the constructor

08-Oct-2009 Alexander Guevara
^ [System] JavaScript calls reduced to one framework for the wrapper
- [System] Deleted unnecessary JavaScript and CSS files
# [System] Pagination arrows display the right page number
^ [System] JavaScript file extensions changed to ".telus" so the server do not block them
# "View Issues" The size for the drop down menus filters is fixed, giving more space to pagination
+ "View Issues" List can be filtered by "Reported By" column

09-Oct-2009 Alexander Guevara
+ [System] Session override to make tests without login in.
+ [System] Added content length to HTTP header
# [System] When an error occurs sending emails the class was destroyed and gives an error trying to clean email addresses
# "Import" Upload dialog box not showing on IE
+ "Administration" An email can be sent from the administration module for testing email functions (View logs for more information)
+ "Administration" New module for checking the 'System Variables' applied for the tool (e.g. Admin Name, Admin Email, etc)
+ [System] Added new functions for parsing PHP files as HTML for user content
# "Users" JavaScript error when trying to add a new user

13-Oct-2009 Alexander Guevara
^ [System] Optimized index page, template loads once
+ [System] Added browser column to audit table

14-Oct-2009 Alexander Guevara
+ [System] Added new field in "issues_index_fields" to get the real field name for quey optimization in "View Issues"
^ [System] View Issues page only queries the selecterd fields depending on the chosen profile (Optimization)

15-Oct-2009 Alexander Guevara
# "View Issues" Issue id was not being sent in HTTP post for modification
+ "View Issues" Added context menu for ordering columns

22-Oct-2009 Alexander Guevara [TAG 1.7.0]
+ "View Issues" New and redesigned filtering and order, now the filters and orders are applied for every header in the view
+ "View Issues" More than one filter can be done within a header (e.g Priority 1 and Priority 3)
+ "View Issues" Added option to clear all filters within a header

26-Oct-2009 Alexander Guevara
+ [System] Browser detection functions
+ [System] Added new feature for mobile phones. Read only access for mobile browsing

27-Oct-2009 Alexander Guevara
+ [System] If no records the pagination functions returns only the page number (1)

29-Oct-2009 Alexander Guevara
+ [User] Added detailed view for issues in handheld devices
+ "Login" If user name is not present, the cursor is focused in the user name field [ Feature ID# 36 ]
# "Add Issue" After modifying an Issue using the Click and Next button the filters are kept [ Bug ID# 17 ]
+ "Export" Added random string in file name to prevent duplication and give more security to access files directly

30-Oct-2009 Alexander Guevara
+ [System] New configuration value added to get the TTL for a temporal file (files_delete_temp)
+ [System] Temporal files are checked and deleted if the TTL is greater than config value (files_delete_temp)
+ "Users" Added menu items for administration in "Users" module
+ "Groups" Added menu items for administration in "Groups" module
+ [System] Added new dictionary language (Spanish) +Experimental

02-Nov-2009 Alexander Guevara [TAG 1.7.5]
+ [System] Adjust height for menues (this gives support for multilanguage in IE)
+ [System] Finished Spanish language for application
+ "My Account" Language can be set within "My Account" menu

04-Nov-2009 Alexander Guevara
+ [System] New table "mails" to store emails sent by the application when no mail function is available
+ [System] New option added for email_method in configuration. The option 'db' must be used to insert emails in the database

05-Nov-2009 Alexander Guevara
+ [System] Web service and Cron jobs files to send emails using the database storage engine for messaging

06-Nov-2009 Alexander Guevara
+ "Projects" Related Users Tab is categorized by groups. Easier to assign users to a project

09-Nov-2009 Alexander Guevara
+ "Projects" All users can be selected within a group clicking on the group name in the "Related Users" tab
+ "Add Issue" Added Export to PDF button in detail view.

11-Nov-2009 Alexander Guevara
# "View Issues" Filter icon is displayed in the header when a filter condition is applied from the users' preferences
$ "My Account" Second Tab name changed, now is for filtering and language instead of "Startup Preferences"
# "View Issues" Column order works as expected, no concatenation on fields
+ "View Issues" Added icon for displaying the order in a header

12-Nov-2009 Alexander Guevara 
+ "View Issues" One set of icons for displaying the filters and order
+ "Edit Issues" Ability to export to PDF Issues' details
+ "View Issues" Added order capability to 'Detailed Description' field

13-Nov-2009 Alexander Guevara 
+ "Administration" Added menu for System Profiles

16-Nov-2009 Alexander Guevara
+ "Administration" Profiles can be added,modified and deleted within the administration menu.
+ "View Issues" Profile drop down menu now put into categories all the options available. System Default is inside 'System Profiles' category 

17-Nov-2009 Alexander Guevara
+ [System] Added cron job (automated task) to mail server when not mail server is available in the production server.
+ [System] If an error occurs, instead of sending the user to the index page to prevent a loop, we force him/her to logout from the application
+ "Administration" Current sub-module is highlighted
+ "Administration" Application activity can be viewed within the 'Audit' sub-module.Standard filtering and ordering is applied to the headers

18-Nov-2009 Alexander Guevara
+ "Administration" Added sub menu to all administration pages
# "Add Issues" History tab removed from form when creating new issues [ Bug ID# 19 ]
# "My Account" Phases are ordered by phase_order field [ Bug ID# 18 ]
# "Mobile Version" No template error when clicking on the logo [ Bug ID# 21 ]
+ "Administration" Added system table OEM [ Feature ID# 40 ]
+ "View Issues" After applying a filter or order the view stays the same (same column and X coordinate) [ Feature ID# 39 ]

19-Nov-2009 Alexander Guevara [TAG 1.7.8]
# "Reports" Link for 'See previous table' works as reset for the view instead of trying to get previous content [ Bug ID# 22 ]
$ "Reports" Changed 'See previous table' to 'See main table'
+ "Projects" When an user is creating a project, it is automatically added to the 'Related Users' list

20-Nov-2009 Alexander Guevara
+ [System] New field "user_id" in attachments table to set the owner of the file
+ [Issues] Every time an user upload a file, this will add the user as the owner
+ [System] Attachments can only be deleted by the file owner or administrator

23-Nov-2009 Alexander Guevara
# [Export] Added special character to the list of no standard characters for exporting to excel

26-Nov-2009 Alexander Guevara
+ [System] Classes and functions to force password change

30-Nov-2009 Alexander Guevara
+ [System] After 120 days (configurable via configuration), the user password must be changed.

07-Dec-2009 Alexander Guevara
+ [Issues] Added button for clearing search results in the tool bar
+ [Import] If a string is found with the N/A option, it will be replaced by ""
^ [Issues] Software Version field now is able to handle up to 100 characters
^ [Import] Date is parsed either if it comes formatted with / or - or .

09-Dec-2009 Alexander Guevara
# [Issues] Technical Priority is calculated after selecting Technical Impact and Probability using JavaScript
+ [Groups] When Creating/Modifying a group, by the time the Fields permissions are assigned the "label" field type force the selection to READ only.
# [Issues] Priority is calculated after selecting TELUS Impact using JavaScript
+ [Issues] If an user does not have the issue's category assigned to his/her profile, the issue will be in read only mode
^ [Issues] Buttons for Save, Save & Next and Export to PDF can be individually set for hide or unhide.
+ [Users] User can be enabled/disable in the Users' Configuration module, field is displayed in the main list

26-Jan-2010 Alexander Guevara
# [Import] When importing from vendors comments if a "N/A" is found we set it to BLANK or NULL
# [Import] When importing from telus business Impact if a "N/A" is found we set it to BLANK or NULL
# [Export] When exporting data to Excel, blank fields are created as "N/A" string to prevent shifting of cells when exporting to XML 

29-Jan-2010 Alexander Guevara
+ [System] New table for Category phases
+ [Administration] Phases are categorized in the View
+ [Issues] New phases added to Issues
+ [Issues] Phase Category concatenates with phase name for easy visualization

01-Feb-2010 Alexander Guevara
+ [Issues] Added "Work Around" and "Likelihood of Occurring" fields in "Reporter Comments" tab to be typed in the application for TIP exporting

02-Feb-2010 Alexander Guevara
+ [Export] Added TIP profile
+ [Export] Excel file is created with header and basic template for TIP Document

03-Feb-2010 Alexander Guevara
# [Account] Fixed issue with saving profiles. Columns were shifted after saving a profile and no modification were made to the order display
+ [Export] Finished TIP document export template. Some fixes required, waiting for testing
# [Export] The final excel file will only have the Issues filtered in the "View Issues" list

04-Feb-2010 Alexander Guevara
# [Issues] Columns has fixed styles, now the header and content are the same width. Words won't expand cell
$ [Projects] "Related Users" tab -> "Users"
^ [Projects] Model field is required
+ [Issues] Filters can be saved and applied to users' account [ Feature ID# 042 ]

05-Feb-2010 Alexander Guevara
^ [Groups] All fields have access for Write & Read, customizing fields were not allowing "Priority" changes when saving "Issues"
+ [Issues] Saved filters can be applied for a view
+ [Issues] Filters icons have two states (selected and deselected), per item in the context menu
+ [Account] Saved filters can be deleted from "Saved Filters" tab
+ [Account] The very first user's template is selected just in case it needs modification [ Feature ID# 047 ]
+ [Account] New button added for saving new template as one template is being selected.

08-Feb-2010 Alexander Guevara
+ [Account] After saving a profile the page is redirected to "View Issues" page [ Feature ID# 046 ]

09-Feb-2010 Alexander Guevara
+ [Issues] Better format for headers
+ [Projects] Added project model number

10-Feb-2010 Alexander Guevara
+ [System] Added "Export" button language field in languages files
+ [Export] Finished first draft for TIP export using dynamic variables
+ [Export] When clicking on "View Issues" filters are remembered

11-Feb-2010 Alexander Guevara
^ [Profiles] No FX when deleting a profile
^ [Account] No FX when deleting a profile
^ [Export] Added Phase Category to Still in Phase and Fixed in Phase

12-Feb-2010 Alexander Guevara
+ [Export] Extra releases information can be added, set headers and its content
+ [System] Added new function for basic href code
+ [Export] When exporting TIP Documents if no model name or number exist, a link is added to open project modification page
+ [Export] Added OEM name to TIP Information TAB
+ [Export] Added link to TIP Document eRoom within the TIP export wizard
+ [Login] The view remembers the latest selected filter
+ [Export] TIP Document export released

15-Feb-2010 Alexander Guevara
^ [View Issues] Notification for headers when filters and orders are applied. Now headers are identified by colors instead of icons. Prevents image overlapping [Bug ID# 023]
+ [System] New parameter for 'html_set_all_content()' function. Legend can be set for wrapper
+ [Issues] Legend added to show information about colors in headers for filters
- [Account] No more filters for Phases or Categories in "Filtering Options".
+ [Account] Header notification type for headers in view, can be selected by the user in "Filters and Language" preferences
^ [Export] Changed "N/A" text for "N/D".
^ [Import] Changed "N/A" text for "N/D".
+ [Export] Background colors on first column depending on the Issues' Status (user defined) [Feature ID# 45]

16-Feb-2010 Alexander Guevara
+ [Account] Columns colors for extracted excel file can be customized
+ [Account] Filling method for extracted excel file can be chosen by the user. Two options are available, first column or full row
# [Issues] After saving an Issue the page, filters and orders are kept [Feature ID# 43]

17-Feb-2010 Alexander Guevara
+ [Issues] Buttons added for Save & Exit, Save only and Save & Previous operation [Feature ID# 48]
# [Export] TIP Releases header now has the correct border line
^ [Export] Exporting a system profile document overrides the use of user's cell formatting
+ [Profiles] System profile list created as an independent window
+ [Export] Export files can be filtered using the Search utility

18-Feb-2010 Alexander Guevara
+ [Export] Added new elements and features for TIP exporting
+ [Export] Added vendor name to TIP document
+ [System] New table for TIP export audit
+ [Export] When exporting TIP documents, a new Issue number is assigned (auto numeric). Information is saved in a table to relate real issue number with the TIP one
+ [Account] Option for not having any fill type for exporting issues
+ [System] Files can be attached in email messages
+ [System] Email templates can be created in HTML format OR in TXT text files
+ [Export] An email is sent to the "TIP Admin" every time a TIP document is created.
+ [System] Variable for "TIP Admin" added to the configuration table
+ [Issues] Icons for exporting Issues are restricted to users' permissions
^ [Issues] Icons fixed for IE, now PNG files work with transparency
^ [System] Pagination optimized and fully compatible with IE6 (arrows are aligned and links only when pages are available)

19-Feb-2010 Alexander Guevara
# [Account] Fixed display in "My Account" for Tab "Export". In IE it was not showing properly

22-Feb-2010 Alexander Guevara
+ [Issues] Added "Client Impact Description" field
^ [Issues] No more "Add Timestamp" button for "TELUS Impact Description" and "Client Impact Description" as those fields have no history.
^ [Export] Client Impact description added to TIP Document
- [Export] TELUS Impact description removed from to TIP Document

23-Feb-2010 Alexander Guevara
^ [Export] Changed "N/D" text for "** NO DATA **".
^ [Import] Changed "N/D" text for "** NO DATA **".
+ [System] Module language for notifications was missing
+ [Profiles] Profiles can be enabled/disabled in the main list
^ [Issues] Search box text color changed to black
+ [Export] TIP Document cannot be created if Firmware or Software Version is missing
# [Export] TIP Number label in TIP Document form has the right format in IE
# [Export] Technical Information tab now has the right font size in IE
# [Export] TIP Releases Tab is now working in IE
+ [Export] New "Preview Tab" with Issues when exporting TIP Documents
+ [Export] TIP Document cannot be created if no data is found in any of the issues to be exported

24-Feb-2010 Alexander Guevara
+ [Admin] New view for TIP Documents audit
+ [Admin] Issue # in TIP Documents audit opens a new window with all the issues details

25-Feb-2010 Alexander Guevara
+ [System] Only force password change if configuration value is greater than 0
+ [Projects] Added checkbox to Group names in Projects Users tab
+ [System] Updated Powerpoint Presentation

01-Mar-2010 Alexander Guevara
$ [Issues] Export TIP icon text changed "Export TIP Document" -> "Export to TIP Document"
# [Export] Several format changes in exported TIP document

04-Mar-2010 Alexander Guevara
# [Profiles] Icon appears in "Enabled" column (IE specific)
# [Users] Adding bulk users to a project using the group name checkbox will select/deselect all checkboxes
$ [Administration] TIP Button/Module moved to main menu
- [Export] Removed commas in title for TIP Document
$ [Export] Changed Category -> Headers in Releases adding

05-Mar-2010 Alexander Guevara
+ [Export] Information for TIP Document is saved for future releases in the same project. Selected issues, releases, technical information, etc

09-Mar-2010 Alexander Guevara
+ [Export] At least one issue is needed for exporting a TIP Document.
+ [Export] Removal of issues is allowed within the TIP Document export "Wizard"
$ [Login] Error message for login information has been changed, now it is not explicit about password or account
- [Login] Login user instructions changed, now it does not explicit explain how the username convention is
^ [Export] Project model name and number modification is opened in the same window, after saving it refreshes the information

10-Mar-2010 Alexander Guevara
# [Export] TIP Document project title now underlines and get bold the right way.
+ [Export] TIP exported issues can be modified and saved within the same window in the preview tab
+ [Export] TIP item names for releases are auto complete enabled

11-Mar-2010 Alexander Guevara 
+ [System] Mobile version now has its own folder, this is for improving maintenance

17-Mar-2010 Alexander Guevara 
+ [Export] TIP Document export has one button for saving data, data is saved when exporting as well.
+ [Export] New column for TELUS Impact Description (read only) when previewing issues

19-Mar-2010 Alexander Guevara [TAG 1.8.2]
+ [Export] TIP Document is now being created within the TIP class not the Export class

20-Apr-2010 Alexander Guevara 
+ [Issues] Issues can be sorted if they contain a search condition
^ [Export] Mandatory fields are in red in field form
^ [Export] TIP export form selects first tab only when entering for the first time, when saving it will preserve the selection
# [Export] Break lines problem fixed in IE for saving issues within the TIP form
# [Export] Double quotes changed to single quotes

29-Apr-2010 Alexander Guevara 
^ [Export] Launch Model Name is not mandatory when exporting TIP documents
^ [Export] Project values can be changed even if model name and number are present
^ [Export] When adding headers in Releases tab, Item Description field is not mandatory
^ [Export] Added bold font to Releases headers 

17-May-2010 Alexander Guevara 
^ [Export] Software and Hardware versions can be chosen from a dropdown menu

16-Jun-2010 Alexander Guevara 
^ [Import] Functional Area is really attached to the selected category

24-Jun-2010 Alexander Guevara 
+ [System] Added new fields to groups table, set if group can have more than an user selected
+ [Projects] Just one user can be selected if group is set to multiple_select = 0

07-Jul-2010 Alexander Guevara 
+ [System] Profiles function receives group ID as a parameter
+ [Issues] Exclude profiles depending on group permission
+ [System] Verify profile with permission, no profile? reset to "System Default"

13-Jul-2010 Alexander Guevara 
+ [Administration] When adding a vendor we can choose a default user
+ [Projects] Selecting a vendor will automatically select a the default user

20-Jul-2010 Alexander Guevara 
+ [Help] Added Terms and Conditions page

09-Aug-2010 Alexander Guevara 
+ [Index] Added Date Modified column to Admin Default View
+ [Issues] New "Last updated" field when modifying an issue
+ [Issues] Send email notification when an issue is updated or added
^ [Webservice] Select emails with no send at date

18-Aug-2010 Alexander Guevara 
^ [Projects] Only enabled users appears in the users list
^ [Projects] Changed text box size in projects' phases

20-Aug-2010 Alexander Guevara 
+ [Projects] Added two new columns to main view, Model and Model Number
^ [Mails] When the recipient is a non-TELUS address, the mail is sent to the system admin

23-Aug-2010 Alexander Guevara 
+ [Issues] Waived in Phase field added
^ [Issues] Fixed in Phase, Waived By and Waived in Phase are mandatory

24-Aug-2010 Alexander Guevara [TAG 1.8.4]
- [Issues] Technical Pirority and Technical Probability were removed
+ [Issues] New column form comments on deleted issues
^ [Issues] When deleting an issue, a reason needs to be provided.

10-Sep-2010 Alexander Guevara
# [Account] Password change recognizes real password string (clean value)
^ [Projects] Changed column order, OEM goes first
^ [Projects] Changed order, first order is by OEM, then by project name

13-Sep-2010 Alexander Guevara
^ [Issues] Still in Software Version and Fixed in Software Version are automatically set when choosing phase
+ [Projects] Still in Software Version and Fixed in Software Version columns added to "Phases Versions" tab

20-Sep-2010 Alexander Guevara
+ [Issues] Found in SW Version, Found in HW Version, Still in Phase and Still in SW version can be filtered in the view
+ [Core] New mootools core added
^ [Projects] Just one field for versions (still, found in & fixed). 

24-Sep-2010 Alexander Guevara
+ [Issues] Filter saving does not store the project 

09-Dec-2010 Alexander Guevara
^ [Issues] Notification email
^ [Issues] Notification is not sent if the user is the same as the owner

13-Jan-2011 Alexander Guevara
# [Issues] Notification email will send real values instead of IDs ( Amandeep's email)

24-Jan-2011 Alexander Guevara
# [Issues] Added real values to notification emails for combos

10-Feb-2011 Alexander Guevara
^ [Issues] Upload file size is now up to 300MB

25-Feb-2011 Alexander Guevara
^ [Global] Changed font type to textareas to match input boxes
# [Issues] Uploads can be made through https using Firefox

28-Feb-2011 Alexander Guevara
^ [Issues] Bug Fixes phases deleted, the issues under those categories were moved to their respectives iterations.

11-March-2011 Alexander Guevara
# [Issues] Save and Next buttons work with searches
^ [System] If a project id is received in the login page, we redirect the user to that project once logged in

06-May-2011 Alexander Guevara
^ Save and Next goes to next issue in list [Requested by Amandeep]
^ When doing a search, the default order is by issue number asc

|V 1.8.5| 
26-May-2011 Alexander Guevara 
+ [Issues] Added private function PreventImpactChange(). This prevents some users to change the technical impact on an issue [#26] -> Private request by Management
+ [Issues] When the priority for an issue is 1 or 2, the TELUS Impact Description and Client Impact Description become a mandatory field [#19]
- [Issues] Removed Technical Probability and Technical Priority fields in exported PDF file
- [Mobile] Removed Technical Probability and Technical Priority fields in the detail view
- [Issues] Removed Technical Probability and Technical Priority fields in exported PDF file

08-Jun-2011 Alexander Guevara 
+ [Issues] Added icon to show the user a particular issue has attachments [#18]
+ [Issues] Added extra information for attachments (Uploaded by and Date) [#20]
+ [Issues] Modifications on emails notifications. Please refer to features 21,23,28,30

02-Aug-2011 Alexander Guevara 
+ [Issues] Added vendors to notifications when an issue is created/modified
+ [System] Email notifications now can be sent to external users (non-telus addresses)

25-Aug-2011 Alexander Guevara 
^ [Issues] Issues owners can change Technical Impact
^ [Issues] Project name added to emil notifications

19-Sept-2011 Alexander Guevara 
# [Issues] Fixed bug where P1 and P2 issues were not asking for TELUS Impact Description. Reported by Daryl

29-Nov-2011 Alexander Guevara 
^ [Issues] Cannot choose "Still in Phase" options if the phase occurs earlier than the one selected on "Found in Phase" [39]

13-Jan-2012 Alexander Guevara 
+ [Issues] Added project name as a header when viewing an issue detail. Feature requested by Sandra Illie [#42]

18-Jan-2012 Alexander Guevara 
+ [Account] Users can remove projects form the dropdown list in the home page
+ [Issues] Dropdown list for prjects has been revamped. Now is organized by Vendor Name and Project name
+ [TIP] Added LTE as a feature in the TIP Document export module

29-Feb-2012 Alexander Guevara 
# [Issues] Profile stays selected when changing projects
# [Account] Latest selected profile is displayed in "My Account->Profiles"

30-May-2012 Alexander Guevara 
# [Core] Error when username did not have any project assigned to his/her account

06-Jun-2012 Alexander Guevara 
# Project list displays all projects even when a Device Lead has been deleted from the database
# Device Lead cannot be deleted if he / she has one or more projects assigned

12-Jun-2012 Alexander Guevara 
+ [Export] New checkbox to add deleted issues to the exported excel file

21-Dec-2012 Iris Wu
^ [Issues] DLs can now use quick delete button to delete issues on 'view issues' page

07-Feb-2013 Iris Wu
# New Firevox versions 18.0.x will fire javascript twice when user click on issue column filter links.  users unable to use filters.
Fixed: will return false after running 'elementClick' to prevent it from firing twice.

13-Feb-2013 Iris Wu
+ Added zone3 attachment backup url to configuration table
INSERT INTO `issues`.`configuration` (`configname`, `configvalue`) VALUES ('attachment_backup_url', 'http://209.29.243.193/issue_tracker_attachment/'); 
^ Modified class.attachment download action.  If file not found in upload/project/ folder, then try to look for it from attachement_backup_url which can be found from configuration table.  Only throw error if file not found in both location.

13-Feb-2013 Iris Wu
^ Fixed error message when attachment cannot be found.

07-Mar-2013 Iris Wu
^ changes on db to support Multi-Brand feature
1) Added Multi-Brand handset (id=10) option under 'device type' in 'project' form
2) Added info_brands table and 4 brands
3) Added "mb_brands" column in 'projects' table
4) Added "brand_id" column in 'projects_software_versions' table
5) Added "mb_brands" column in 'issues' table
6) Added "mb_brands" row in 'issues_index_fields' table		  (****MANUALLY ENABLE GROUPS TO HAVE ACCESS TO THIS FIELD****)
7) Added "mb_brands' row in 'issues_available_fields' table	  (****MANUALLY ENABLE GROUPS TO HAVE ACCESS TO THIS FIELD****)
8) Modified 'view_issues' on DB to include 'mb_brands' column (****DO IT MANUALLY BY ALTERING THE VIEW****)
9) Modified 'export_tip_document_main' table, 'tip_number' to varchar(100)
10) Modified 'export_tip_document_main'->'tip_sw_version' and 'tip_hw_version' to VARCHAR(200) instead of VARCHAR(50)
11) Need to go into Admin->Field List->Save to re-write the field_order on database. (MANUALLY DO IT ON LIVE SERVER)

INSERT INTO `issues`.`device_types` (`device_name`) VALUES ('Multi-Brand handset'); 

CREATE TABLE `issues`.`info_brands`( `brand_id` TINYINT(4) NOT NULL, `brand_name` VARCHAR(50) NOT NULL, `custom_order` SMALLINT(6) NOT NULL DEFAULT 0, `bits` INT(11) NOT NULL DEFAULT 0, `preferences` TEXT, `enabled` TINYINT(1) NOT NULL DEFAULT 1, PRIMARY KEY (`brand_id`, `bits`) ); 
ALTER TABLE `issues`.`info_brands` CHANGE `brand_id` `brand_id` TINYINT(4) NOT NULL AUTO_INCREMENT;
INSERT INTO `issues`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('TELUS', '1', '1'); 
INSERT INTO `issues`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('Koodo', '2', '2'); 
INSERT INTO `issues`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('Clearnet', '3', '4'); 
INSERT INTO `issues`.`info_brands` (`brand_name`, `custom_order`, `bits`) VALUES ('Rockhopper', '4', '8');

ALTER TABLE `issues`.`projects` ADD COLUMN `mb_brands` VARCHAR(100) NULL COMMENT 'Store brands for multi-brnad projects' AFTER `device_type_id`; 

ALTER TABLE `issues`.`projects_software_versions` ADD COLUMN `brand_id` INT(10) DEFAULT 0 NOT NULL COMMENT '0 = single brand project' AFTER `phase_id`, DROP PRIMARY KEY, ADD PRIMARY KEY (`project_id`, `phase_id`, `brand_id`); 

ALTER TABLE `issues`.`issues` ADD COLUMN `mb_brands` VARCHAR(100) NULL COMMENT 'Issue brands (multi-brand projects only)' AFTER `issue_id`; 

INSERT INTO `issues`.`issues_index_fields` (`field_name`, `field_type`, `field_order`, `column_size`, `column_align`, `excel_column_size`, `excel_field_order`, `min_width`, `real_field_name`) VALUES ('mb_brands', 'mb', '1', '100', 'left', '20', '1', '30', 'mb_brands'); 

INSERT INTO `issues`.`issues_available_fields` (`field_id`, `field_name`, `field_html_type`, `show_on_screen`, `http_field_name`, `is_required`, `category`, `max_length`, `min_length`, `special_validation_mask`, `data_source`, `field_order`, `display_on`, `tab_order`, `columns`, `read_only_on_edit`, `enable_timestamp`, `subtitle`) VALUES (NULL, 'mb_brands', 'checkbox', '1', 'mb_brands', '1', 'submission', '0', '0', NULL, 'brands', '8', '1', '1', '2', '0', '0', NULL); 

ALTER TABLE `issues`.`export_tip_document_main` CHANGE `tip_number` `tip_number` VARCHAR(100) CHARSET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'TIP Number'; 

ALTER TABLE `issues`.`export_tip_document_main` CHANGE `tip_sw_version` `tip_sw_version` VARCHAR(200) CHARSET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'Software Version', CHANGE `tip_hw_version` `tip_hw_version` VARCHAR(200) CHARSET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'Hardware Version'; 

^ Script changes
1) + added multi-brand support under projects add/edit form.
		- basic information -> device type -> multi-brand handset-> select brands checkboxes
		- Phases Versions -> will display brand specific software/hardware versions text boxes

2) ^ Modify user Group Field Access to include 'Brands' field.  Used same access level as "Category"
3) + Added multi-brand filter on issue list view
4) ^ Modified auto-fill feature in 'found in S/W H/W' versions to work with multi-brand selection when create/edit issues
5) + Added Multi-Brand support for Exporting TIP document.  It will capture brand unique values for the following fields
		- TIP number
		- TIP comment
		- SW Version
		- HW Version
		->Will only export issues that affect the selected brand to export

# Bug fixes
1) #2 Fixed.  Now Export TIP->"Export & Save" button will also save Preview Issue tab's info.
2) #1 Fixed.  Now can search with OEM name and Project Name.  All words must match either fields.  Corrected search box default text to "OEM/ Vendor / Project Name"

11-Mar-2013 Iris Wu
#3 Fixed. Now changing brands selection when editing issue will also update 'found in SW/HW' textbox.
#4 Fixed. Now changing 'Still in phase' will auto fill the 'still in phase S/W' textbox.
#5 Fixed. Now Brands selection row will display "Brands" as field name in My Account->Profiles.
#6 Fixed. Now Email notification will capture brands changes when editing issues.
#7 Fixed. Now when creating or editing issue, brands that are not inscope for the selected project will be hidden.  N/A checkbox will be checked and disabled for single brand projects.
#8 Fixed. Now TIP document issue list will remains the same after exporting specific brand's TIP document.

14-Mar-2013 Iris Wu
#9 Fixed.  Typos fixed on English support.
#13 Modified.  Now when adding new attachments, history and email notification will be tracked.  When removing attachment, history will be tracked.
#14 Fixed.  Now "Fixed in SW" will auto populate S/W version when a phase is being selected.
#15 Fixed.  Now user can modify and save issue even without multi-brand field permission.
#16 Fixed.  FF issue.  FF will highlight the box in red even when attribute "required=0".  Changed the script so that required attribute will not appear if the field is not required.
#19 Changed.  Now issues that does not apply to any brands will show "N/A" on the issue list view.
#20 Fixed.  Now sorting works.  Sort alphabetically.
#21 Fixed.  Now User Group with "Read Only" permission for Multi-Brand field access will display disabled check boxes for Add/Edit issue form.
#22 Fixed.  Changed prompt text to be more specific.
#25 Fixed.  Now uncheck features will prompt and stop you from exporting.
#27 Fixed.  FF issue.  FF fails to get AccountTips info in javascript which caused the rest of the javascript to stop executing.  Now disabled this line when browser fails to get a value.
#29 Fixed.  Now changing brands selection on a multi-brand project will have effect on the issue list and issue editing form.

15-Mar-2013 Iris Wu
#10 Removed.  "Import New Issues" from template button has been removed.  Instruction text updated.
#31 Removed.  Removed Spanish as one of the language option.
#32 Fixed.  Now if there are any empty fields on Issues tab, then user will not be able to export.  Empty fields row will turn red.
#34 Fixed.  LDAP is no longer a required field when creating new users.
#35 Fixed.  Need to go into Admin->Field List->Save to re-write the field_order on database. (MANUALLY DO IT ON LIVE SERVER)
#36 Fixed.  Fixed typos of "Still as Issues" in create/edit issues form.
#37 Fixed.  Now if business impact is not being set, then javascript will not calculate the final telus impact.
#38 Fixed.  Now if no filtering is being set, then javascript will not try to display any icons.
#39 Fixed.  Now when adding issues, javascript will not try to look for 'business impact'.

15-Mar-2013 Iris Wu
#40 Fixed.  Disabled the line to initiate FileManger object.  Feature is being removed as it is not working anymore.
#44 Fixed.  Removed "Folder Management" buttons on Admin Panel.
#46 Fixed.  Increased min-width for wrapper div from 1100px to 1200px.

15-Mar-2013 Iris Wu
#32 Fixed.  IE unable to use 'get('rel')' method on TR.  Changed to use TR.rel to get rel value.
#41 Fixed.  RegExp failed to extract the URL properly on Firefox.  Fixed by using different pattern match.  works on all browsers.
#45 Fixed.  Wrong path were being used for the calendar javascript files.  Corrected the path.

18-Mar-2013 Iris
#32 Fixed.  When exporting TIP document, script will check all fields and prompt if empty.  IE errors fixed.

19-Mar-2013 Iris
#50 Fixed.  Enable users to use same project name for different device type or OEM name.  Also will display brand name for handset devices.
#51 Added.  Added "TRP Tool Project Name" field in Create/Edit Project form, which provides linkage between TRP tool and Issue Tracker.

DB Changes:
1) Added configuration row to get TRP Projects information
2) Added column "trp_project_id" in 'projects' table

INSERT INTO `issues`.`configuration` (`configname`, `configvalue`, `configdescription`) VALUES ('trp_projects_url', 'http://209.29.243.197/trp/get_projects_array.php?key=kd98djel', 'Get all existing projects on TRP Tool'); 

ALTER TABLE `issues`.`projects` ADD COLUMN `trp_project_id` INT(10) NULL COMMENT 'TRP Project ID' AFTER `is_enabled`; 

19-Mar-2013 Iris
#52 Fixed. Removed extra digit on the 'Select from list' text on "TRP Tool Project Name" field
#53 Fixed. For multi-brand projects, it will show "Multi-Brand", for all other projects, it will show the brand name after the project name.

19-Mar-2013 Iris
#54 Fixed.  Launch Model Name and Model Number are not mandatory now.
#55 Fixed.  Changed the wording when project name is already being used.
#56 Fixed.  Now select all/uncheck all will also have effect on the group checkboxes.

27-Mar-2013 Iris
#58 Changed.  Now by default, for single brand projects, when creating new issue, it will have the project brand selected by default.

28-Mar-2013 Iris Wu
#59 Fixed.  Now when saving without selecting any brands will prompt the user to select at least one brand or N/A.
#60 Fixed.  Now S/W and H/W version will be auto populated.

04-01-2013 Iris
#60 Fixed.  Now when creating new issue in single brand, s/w and h/w version auto-fill correctly.
#61 Fixed.  Now when issue selected as "N/A" for brands, then s/w and h/w version will not auto-fill.

04-02-2013 Iris Wu
#62 Fixed. Now Brands column will only show up for multi-brand projects.

04-03-2013 Iris Wu
#63 Fixed.  Now existing issues with 'N/A' checked and grey-out will be able to auto-fill S/W H/W.

04-03-2013 Iris Wu
#64 Fixed.  Now new projects with single brand will not display multi-brand fields and drop down menu.

06-14-2013 Kenny Wong
#73 Fixed.  It's now able to save user preferences info even if no project has been selected in the "My Account" > "Filters and Language" > "Project".

07-04-2013 Iris Wu
#77 All Device Leads can only see projects assigned to himself as a prime under 'Project' tab

07-05-2013 Iris Wu
#74 fixed all typos with "Plase" instead of "Please"
#75 removed password capturing in audit logs.
#76 The bottom Save & Prev and Save & Next button works according to the button name now.  It was swapped previously.
#77 Device Lead will only see projects assigned to them on the Project tab
#78 Device lead shall only be able to pick himself as the prime when creating new projects
#79 Device Lead shall only be able to pick himself as the prime when editing an existing project

07-08-2013 Iris Wu
#74 fixed all "Plase" typos.

08-06-2013 Iris Wu
#68 Fixed.  Now user can search for projects by OEM/Project Name/Launch Model Name/Launch Model Number with multiple words
#81 Fixed. Now user can use pagination after doing a keyword search.

23-09-2013 Iris Wu
#84 Modified.  Now DL can view/modify all projects.
#85 Modified.  Now DL can assign projects to different DLs.

09-10-2013 Iris Wu
#87 Added "Open - MR Candidate" issue state
INSERT INTO `issues`.`telus_status` (`status_id`, `name`, `excel_format_scheme`) VALUES ('6', 'Open - MR Candidate', 'open-mr-candidate'); 
#88 modified, make "Open - MR Candidate" show up on default issue filtering

10-15-2013 Kenny Wong
#86 Fixed. Unable to generate TIP document when the model number contains special characters. Solution: replace all special characters with _ when generating the tip document.
#89 Fixed. Fixed typo found in lang.projects.php. "Plaase" should be "Please".

10-30-2013 Iris Wu
#91 Modified.  Added ORDER BY to order status options by status_id, name for issue list page's filtering feature and dropdown list in issue editing form

12-10-2013 Iris Wu
#93 Added "Internal Use Only" option in Issue Edit form.
ALTER TABLE `issues`.`issues` ADD COLUMN `status_internal` TINYINT(1) DEFAULT 0 NOT NULL COMMENT 'Issue flagged as Internal Use Only. OEM will not see the issue' AFTER `status_id`; 

Add following select to 'view_issues' view
`i`.`status_internal`		  AS `status_internal`,

#94 OEM will not see 'Internal Only' issues on the issues list
#95 Added indicator to show 'internal only' under Issue # column
#96 Added filtering to filter 'internal only' issues under Issue # column

12-18-2013 Kenny Wong
#72 Fixed.  Added brand name to the TIP document for all projects.

Query to be added to Database:
ALTER TABLE `test_issues`.`device_types` ADD COLUMN `brand_id` TINYINT(4) NULL AFTER `device_name`; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '1' WHERE `device_type_id` = '1'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '2' WHERE `device_type_id` = '2'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '1' WHERE `device_type_id` = '3'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '1' WHERE `device_type_id` = '4'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '1' WHERE `device_type_id` = '5'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '1' WHERE `device_type_id` = '7'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '3' WHERE `device_type_id` = '8'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '1' WHERE `device_type_id` = '9'; 
UPDATE `test_issues`.`device_types` SET `brand_id` = '4' WHERE `device_type_id` = '10'; 

06-05-2014 Kenny Wong
#99 modified. Change the tip number format to allow XXX.XX.X.

06-05-2014 Kenny Wong
#100 fixed. Change the tip document url from eroom to the TIP document SharePoint Site.

#Query to be added
INSERT INTO `issues`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('external_tip_sharepoint_site', 'https://community.collaborate.tsl.telus.com/sites/wdptso/TIP%20Documentation/Shared%20Documents/Forms/AllItems.aspx', 'Tip Document Sharepoint Site', '1');
UPDATE `issues`.`configuration` SET `configtype` = '0' WHERE `configname` = 'external_tip_eroom'; 

09-19-2014 Iris
#110 Modified.  Now the code will take multiple attachment backup url from the configuration row "attachment_backup_url".  use semi-colon as delimiter for each URL

09-25-2014 Iris
#111 Fixed.  Now "Open- MR Candidate" Issue status will not trigger system to fill in "Closed Date" automatically after saving.

11-10-2014 Iris
#112 Added Single Login.
INSERT INTO `issues`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_url', 'http://localhost/single_login/', 'Single Login Base URL', '1'); 
INSERT INTO `issues`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_passcode', 'ehakeid9', 'Single Login Passcode', '1'); 
#113 Modified.  If user login via Single Login, then when user logout, tool will redirect user back to Single Login UI.
#114 Added.  If user login via Single Login, then when user logout, before returning to Single Login UI, system will update the last_activity timestamp on Single Login system first, this prevent Single Login system from timeout.
#115 Modified.  If user login via Single Login, then issues tracker will not prompt user to update their issues tracker password.
#116 Modified.  If user login via Single Login, when issues tracker session timeout, user will be redirected back to Single Login UI.
#117 Added.  Added webservice in issues tracker to perform credential validation when user try to link issues tracker account to Single Login account.

11-20-2014 Iris
#116 Fixed.  Now removed ajax periodical check for system notification.  the session will not be removed in the background anymore.
#118 Fixed.  Corrected wording for wrong username or password prompt when trying to link account in single login.
#119 Fixed.  Fixed system message in single login when user timeout from issues tracker and redirected back to single login.

12-04-2014 Iris
#120 Fixed.  Fancy upload will now follow URL scheme http/https to call modules to perform file upload
#121 Fixed.  Now Fancy upload will fetch for current browser session id and pass it to the URL when call module for file upload (FF specific issue)

09-Dec-2014 Kenny
#122 Added.  Added mailer folder within the application folder.
             1. mailer/jobs/mail_db.php: Settings in mail_db.php are specific to AWS environment.
             2. mailer/jobs/class.smtp.php: Remove parameter $extra as it wasn't declared in the function and is generating error.
             3. mailer/includes/functions.php: Renamed date_diff function to date_diff1 as it has the same name as the php build in function date_diff and cannot be redeclared again.
             4. mailer/includes/global/functions.php: Same as #3.
             5. mailer/jobs/changelog.php: For previous changelog of mailer please refer to this file.
			 
12-11-2014 Iris
#123 Fixed.  Now javascript will be able to look for current_SID for new and existing issues.		

28-Jan-2015 Iris
#126 Fixed.  Now added a patch to remove the encoded "%5B%5D" => [] from the URL parameters key which caused issues with Firefox version 3.5.	This resolved the issue of generating errors when users add or clear filtering in issues list view when using Firefox.

14-Jul-2015 Iris
#127 Fixed.  Added GetData_no_unclean where it will not run string_unclean_value where it will revert all html entities back to special characters.  Now the View Issues list will be able to display Angle bracket saved in html entities.

14-Jul-2015 Iris
#128 Fixed.  Firefox will no longer add extra characters before or after angle brackets.

07-Aug-2015 Iris
#129 Fixed.  Reduced the found/still/fixed software/hardware versions object in javascript.  which overloaded IE and caused all javascript functions to stall.

07-Mar-2017
#130 Now while generating excel file for issue export we are going to replace all special characters than [0-0a-zA-Z.] to _.

23-Mar-2017
#131 Fixed the worksheet name which was causing an issue upon opening the excel file.
#132 Updated the logic to save the file name for worksheet and remove all the illegal characters not supported by file systems to save file names.

24-Mar-2017
#131 Separated the method to clean the project name in Tip class, so can be used at different places.
#132 Updated the code to remove illegal characters from Tip document creation as it was affecting the export of Tip document.

17-Sep-2018
#133-135 Modified.  Removed TIP Number from the TIP document form and TIP document file name/file content.

24-Feb-2020
#136 Modified.  Modified the Attachment Upload function to remove the dependency of Flash plugin.

28-Apr-2020
#137 Updated.  Added "5G" option under Export TIP Document feature.

01-Jun-2020
#138 Modified.  Increased Session timeout to 30 minutes for attachment upload.

24-Sep-2020
#139 Added.  Added vendor filter for project selection.

10-Oct-2021 Iris
#140 Modified.  Added Godaddy site seal logo in footer.
#141 Modified.  copyright year will display current year automatically.

15-Jun-2022 Iris
#142 Fixed.  Now issues list will not disappear when browser width is smaller than 1400px.

09-Dec-2024 Iris
#143 Modified.  Removed godaddy site seal from footer
#144 Modified.  Destroy session properly when user logout
#145 Modified.  Changed single login logic.  check against phpsession id and access token, then exhange all other information directly against db
#146 Modified.  Redirect user to single login if there is no active session.

07-Jan-2025 Iris
#147 Modified.  Enabled HTTPOnly and secure cookie in php.ini
#148 Modified.  Always generate new phpsession id when user login
#149 Modified.  Redirect user back to single login if user attempt to access took login page
#150 Modified.  Removed system variables, dashboard, audit pages in admin panel.  make system tables as main landing page for admin panel
#151 Modified.  Removed help and feedback buttons.

16-Jan-2025 Iris
#152 Removed.  Removed password related functions and columns in db table.
#153 Removed.  Removed ldap related functions and columns in db table.

28-Jan-2025 Iris
#154 Added.  Added CSRF token in add/edit issue form.
#155 Added.  Added CSRF token in delete issue function.
#156 Added.  Added CSRF token in upload attachment feature
#157 Added.  Added CSRF token in add/edit project form.
#158 Added.  Added CSRF token in delete project function.
#159 Added.  Added CSRF token in all system tables add/edit/delete functions
#160 Added.  Added CSRF token in add/edit user form.
#161 Added.  Added CSRF token in delete user function.
#162 Added.  Added CSRF token in add/edit group form.
#163 Added.  Added CSRF token in delete group function.
#164 Removed.  Removed Field List feature in admin panel
#165 Removed.  Removed Profile feature in admin panel
#166 Removed.  Removed TIP documents view only function from navigation menu
#167 Fixed.  Fixed attachment upload prompt when there is an upload error.

06-Feb-2025 Iris
#168 Added.  Enabled X-Frame-Options "SAMEORIGIN" in apache config
#169 Added.  Enabled Content-Security-Policy: frame-ancestors 'self' in apache config
#170 Added.  Eanbled X-Content-Type-Options nosniff in apache config

04-Mar-2025 Iris
#174 Modified.  Updated valid file extension for attachment upload.
#175 Modified.  Updated max filesize to 200MB for attachment upload.
#176 Modified.  Added validation to remove null byte from filenames.
#177 Modified.  Added content type validation using finfo validtion.
#178 Modified.  Filename will be unique names when upload to cloud storage.
#179 Modified.  Sanitized real filename for user download and UI display.
#180 Modified.  Limited real filename to 50 characters max.
#181 Modified.  User must have valid session to upload files
#182 Modified.  User must have valid session to download files
#183 Modified.  Added CSRF token to file upload
#184 Modified.  Added CSRF token for file download.

08-Apr-2025 Iris
#188 Fixed.  Fixed issue of string saved with broken html entities strings for new issue save action.
#196 Fixed.  Fixed issue of PHP error when saving new user.
#198 Fixed.  Fixed hardcoded db name in dbcofig.
#199 Fixed.  Fixed incorrect redirection location after PHP validation catches an error for edit issue action.
#200 Modified.  Retired Export TIP function as it is no longer being used since 2023.
#201 Fixed.  Fixed sql error when saving new issue.
#202 Fixed.  Fixed export to excel function where the generated file throws incorrect file type issue when open with Microsoft Excel.

22-Apr-2025 Iris
#203 Fixed.  Fixed issue of hardcoded domain when user tries to modify existing issue and redirection URL domain is incorrect.

10-Jun-2025 Iris
#205 Fixed.  Fixed all cookie handling functions to use httponly and secure flag.

12-Jun-2025 Iris
#206 Fixed.  Redirect user back to single login if phpsessid or access_token is missing when running ProcessSingleLogin function
#207 Modified.  Turned off display_error on entire tool.

26-Aug-2025 Iris
github #10.  Added phpsessid check on checksession action to prevent user reusing session data from previous user account.

19-May-2026 Kevin
#58 Added Single Login sync during account creation.
#59 Added single login sync during account modification
#61 Added unique email restriction during account creation or modification
#62 Removed username name field in add/edit user form and dropped column in db table
ALTER TABLE `issues`.`users` DROP COLUMN `username`; 
#63 Removed user password recovery feature and db Table
DROP TABLE `issues`.`users_password_recover`; 
#64 Modified session table to user user_id instead of username
ALTER TABLE `issues`.`sessions` DROP COLUMN `username`, ADD COLUMN `user_id` INT NULL AFTER `session_id`;
Created a new `issues`.`view_issues2` SQL view without the `username` column (due to Cloud SQL privileges issue)

20-May-2026 Iris
#208 Removed upload and download related features.
#212 Enabled SES email service
#214 Removed username related codes and column from db table 
#215 Removed user password recovery feature and db table
#217 Fixed bug where session table recorded user_id=0 when system check session and update the session row
#218 Cleaned up users table.  Removed unused columns.
ALTER TABLE `issues`.`users` DROP COLUMN `username`, DROP COLUMN `ldap_id`, DROP COLUMN `secretword`, DROP COLUMN `ldap_flag`, DROP COLUMN `attempts`, DROP COLUMN `change_password`, DROP COLUMN `last_password_change`, DROP INDEX `users_index_1`; 
#219 Fixed bug on prev next button in issues form
#220 Fixed bug where multi-brand checkbox values selected when load up existing issue.
#222 Fixed characters sanitization in email content.  Where characters are displayed in html entity format on received Email
#223 Added issue creator as one of the recipient for issue update email notifications
#224 Added feature to check whether user is enabled before pushing issues update email
#225 Push issue update emails right away using Curl after inserting into mail db

20-May-2026 Iris
#227 Modified update session function to update last_activity on users table

20-May-2026 Iris
#228 Added site_application_version into configurationt able and display version value on footer.
INSERT INTO `issues`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('site_application_version', 'v0.2.30', 'Site Application Version', '1'); 

20-May-2026 Iris
#229.  Include gmt timezone difference when capturing last_activity in users table

21-May-2026 Kevin
Fixed an instance of %user.username% in the users_list.html template that was missed.

21-May-2026 Iris
#230 Fixed issue where project form text fields not accepting brackets
#231 Fixed issue when searching for project with search field throws error when using more than one word.

22-May-2026 Iris
#232 Added single_login_site_id in configuration table
INSERT INTO `issues`.`configuration` (`configname`, `configvalue`, `configdescription`, `configtype`) VALUES ('single_login_site_id', '2', 'reference to single_login info_sites table', '1'); 
#233 Modified checksession to check against db session table if session data lost on server side due to load balancer
#234 Added fingerprint into session data

23-May-2026 Iris
#235 Fixed issue of displaying issue brief in purple header with special characters.
#236 Fixed issue of issue brief not showing properly in email body when there is special characters.
#237 Fixed issue of issue text fields content gets truncated due to global sanitization.
#238 Fixed issue of linebreaks being removed on new issue creation.

25-May-2026 Iris
#240 Fixed error when OEM user login to the landing page.
#241 Fixed bug on issue form for technology_id option numeric range validation.

26-May-2026 Iris
#242 Modified code to close php session right away to reduce I/O bottleneck issue.

26-May-2026 Iris
#243 Fix bug of system messsage not dimissing.
#244 Modified fingerprint to work better with load balancer
#245 Modified destroy session not to delete rows matching fingerprint.  match session id only.

27-May-2026 Iris
#246 change session.gc_maxlifetime to 3600 to ensure session data will not be deleted by random garbage collection in one hour
#247 Fixed bug where issue update email lost linebreaks and showed htmlentities instead.

29-May-2026 Iris
#248 Fixed bug with Export to Excel button.

01-Jun-2026 Iris
#249 Fixed issue when OEM user update the issue, issue will lose priority value.

03-Jun-2026 Iris
#250 Fixed project form save to exclude hidden found SW/HW version inputs from submit, preventing truncation on large phase/brand combinations.

04-Jun-2026 Iris
#251 Fixed issue of close project flow, where the mandatory fixed in phase and date close values were not enforced when closing an issue.
#252 Fixed issue of not asking for Telus impact description when the telus impact is medium or high.

05-Jun-2026 Iris
#239 Fixed history tab not displaying changes history.
#253 Removed export to pdf button in issue form.

09-Jun-2026 Iris
#254 Fixed issues on saving strings with characters not compatible with latin1 db tables.

15-Jul-2026 Iris
#255 Fixed issue of status filter not working properly on issues list view.

28-Jul-2026 Iris
#256 Added db-backed PHP session handler support.
#257 Modified cookie setting to use strict mode and samesite=lax to prevent session hijacking.
#259 Modified pr helm to use minreplicas=2 and PDB with minAvailable=1 to prevent downtime during pod upgrade.
#260 Modified helm to use healthz.php lightweight probe check to reduce load.
#261 Removed unused session files in php_libraries.

30-Jul-2026 Iris
#262 Modified single login link feature.  Only create account in single login if user is telus user.
#263 Removed auto populate email address feature in user form.
#264 Added UI feature to update application version.

04-Aug-2026 Iris
#265 Fixed unauthenticated endpoint mail.php.  only allow localhost to access the endpoint.
#266 Removed unused files.
#267 Fixed SQL injection vulnerability in mail.php endpoint.
#268 Fixed cloudobjectdata.php to prevent unauthenticated access to cloud storage.
#269 Fixed graphs.php to prevent unauthenticated access to graphs.

26-Oct-2026 Iris
#271 Fixed CSRF token on red delete button on issues list
#272 Fixed issue where the issue form is unable to autofill the sw information when selecting found-in phase or fixed-in phase