<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences,$Session,$message;
global $data_sites,$data_users_references;
$ssoUserEmail = $_SESSION['SSO_USER_EMAIL'];
#
template_load( 'header' );
?>
<div class="row">
  <div class='col-md-12'>

    <?php  if( $message ){ ?>
    <div class="alert alert-warning">
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      <h5 class="alert-heading fs-5"><?php echo string_get_word('System Message');?></h5>
      <?php echo $message;?>
    </div>
    <div class="clear"></div>
    <?php }?>
  </div>
</div>

<!--Site List-->

<div class="row" style='padding-top: 30px;'>
  <div class="col-md-6 offset-md-3">
    <!-- STARTS TABLE -->
    <table border="0" width="" cellpadding="0" cellspacing="0" class="table table-striped table-condensed">
      <thead style=''>
        <th>Tool</th>
        <th class='text-center'>Account Status</th>
        <th></th>
      </thead>
      <tbody id="content-grid" name="content-grid">
        <?php 
						/**
						* If we have POs we show the summary					
						*/
						if( count($data_sites) > 0 ){
		
							foreach( $data_sites as $_id => $_item ) {					
								/**/
								if ($_item['enabled']==1) {
								/**/
									?>
        <tr class="info-details" rel="<?php echo http_get_link('po',array('do'=>'edit','id'=>$_item['po_id']));?>">
          <td class="link pointer <?php echo $_class;?>" style="vertical-align: middle;" id="">
            <?php echo htmlspecialchars((string)$_item['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></td>
          <td class="link pointer <?php echo $_class;?> text-center" style="vertical-align: middle;" id="">
            <?php if (isset($data_users_references['SITE'][$_id])) { ?>
            <span class="badge text-success"><span class="bi bi-check2-circle fs-5"></span></span>
            <?php } else {?>
            <span class="badge text-danger"><span class="bi bi-ban fs-5"></span></span>
            <?php } ?>
          </td>
          <td class="center <?php echo $_class;?>" id="">
            <div class="btn" style="pointer-events: none;">
              <?php if (isset($data_users_references['SITE'][$_id])) { ?>

        <form method="post" action="<?php echo http_get_link('index',array('do'=>'access_tool'));?>" target="_blank" style="display:inline; pointer-events: all;">
          <input type="hidden" name="site_id" value="<?php echo (int)$_id;?>" />
          <input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');?>" />
          <button type="submit" class="btn btn-success" style="width: 100px;"><i class="bi bi-arrow-return-right"></i>
                <?php echo string_get_word('Enter');?></button>
        </form>
				
              <?php } else {?>
              <button class="btn btn-light disabled" id='no_account' style='width: 100px; cursor: not-allowed; pointer-events: none;'>
                <?php echo string_get_word('No Access');?>
				</button>
              <?php } ?>
            </div>
          </td>
        </tr>
        <?php 
								}
							}#End For each po
						}else{					
							?>
        <tr class="info-details" rel="">
          <td class="even center bold" colspan="10">
            <?php echo string_get_word('Sorry, there are no tools available for your account at this moment.');?></td>
        </tr>
        <?php
							}
						?>
      </tbody>
      <tfoot>

      </tfoot>
    </table>
    <!-- ENDS TABLE-->
  </div>
</div>
<!--All sites end-->

<!-- tab content end -->

<?php template_load( 'footer' ); ?>
<script<?php echo app_script_nonce_attribute();?> type="text/javascript">
$(document).ready(function() {

});
</script>