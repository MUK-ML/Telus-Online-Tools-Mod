<?php
/**
* @version $Id: changelog.php 136 2014-05-29 18:36:13Z x119808 $
* @package apps issues tracker mailer job
* Changelog
*/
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

12-Jun-2014 - v1.1 - Iris Wu
^ modified class.smtp.php  If greeting not received within 60 seconds, then script will be terminated.  need to retry on next cron interval.
^ modified mail_db.php.  If connection failed, then will break the loop and stop sending remaining emails.  
^ modified mail_db.php.  Will update the database table after sending each email out.  So if script timeout, the database 'sent' column is still up-to-date.  This will prevent sending duplicated emails.