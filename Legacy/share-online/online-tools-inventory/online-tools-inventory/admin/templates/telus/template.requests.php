<?php
/**
* @version $Id: template.requests.php 52 2013-09-17 19:46:11Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Requests template
*/
#
global $pagination,$preferences,$message;
global $data_requests;
#
template_load( 'header' );
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_more_results = ( ( $pagination['from'] >= $pagination['total_pages'] ) || (bool)$pagination['from'] )?false:true;
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" class="top-multiple" style="">
	<div class="button top-multiple">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_SAVE));?>" class="lsb button-sign-out" id=""><?php echo string_get_word('Sign Out');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete Selected');?></a>
			</span>
		</span>
	</div>	
	<div id="search-section" style="float:right;margin-top: 3px;">
		<form action="<?php echo http_get_link('requests',array('do'=>'main'));?>" method="post">
		<div style="" class="ds">
			<input style="float: left;" size="20" value="" title="Type your search term" class="search default" name="<?php echo _Q_VAR_SEARCHBOX;?>" id="<?php echo _Q_VAR_SEARCHBOX;?>" maxlength="2048" autocomplete="off">
			<span class="ds" style="float:right;margin-top:-2px;">
				<span class="lsbb">
					<input type="submit" onclick="this.checked=1" class="lsb" value="<?php echo string_get_word('Search');?>" name="btnG">						
				</span>
			</span>
		</div>
		</form>
	</div>	
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
	<?php }?>
	<div id="content-list-wrapper">
		<form name="form-results" id="form-results" action="<?php echo http_get_link('requests',array());?>" method="post" autocomplete="on">
		<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
		<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />
		<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />		
		<div id="content-list" class="">			
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
					<th width="2%"><?php echo string_get_word('system_white_space');?></th>
					<th width="10%"><?php echo string_get_word('Employee');?></th>
					<th width="10%"><?php echo string_get_word('Vendor');?></th>
					<th width="10%"><?php echo string_get_word('Model');?></th>
					<th width="10%"><?php echo string_get_word('Software<br/>Release');?></th>
					<th width="10%"><?php echo string_get_word('Release');?></th>
					<th width="10%"><?php echo string_get_word('Tech Type');?></th>
					<th width="10%"><?php echo string_get_word('Request<br/>Date');?></th>
					<th width="10%"><?php echo string_get_word('Return<br/>Date');?></th>
					<th width="16%"><?php echo string_get_word('Business<br/>Case');?></th>
					<th width="5%" class="center"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_requests as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'even'?>
					<tr class="info-details">
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['request_id'];?>" class="sel-all" value="<?php echo $_item['request_id'];?>" /></td>
						<td class="<?php echo $_class;?>">
							<span class="icons">
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['comments']?'comments.png':'comments-grey.png' ));?>" width="" height="" alt="<?php echo string_get_word('');?>" title="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" alt="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" />
							</span>
						</td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['fullname'];?></td>						
						<td class="<?php echo $_class;?>"><?php echo $_item['vendor_name'];?></td>
						<td class="<?php echo $_class;?>"><span id="parent-model-<?php echo $_item['request_id'];?>"><?php echo $_item['modelname'];?></span></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['software_release'];?></td>	
						<td class="<?php echo $_class;?>"><?php echo $_item['release_name'];?></td>						
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['tech_name'];?></span></td>						
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['date_request'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['date_expected_return'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['business_case'];?></span></td>
						<td class="center <?php echo $_class;?>">
							<span class="icons">							
							<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_DEL,'id'=>$_item['request_id'],'token'=>$_SESSION['csrf_token']));?>" class="delete"><img src="<?php echo html_get_template_image('icon-trash.png');?>" width="" height="" alt="<?php echo string_get_word('Delete');?>" title="<?php echo string_get_word('Delete');?>"/></a>
							</span>
						</td>
					</tr>
					<!-- ESNs-->
					<?php for( $_i=0;$_i<(int)$_item['quantity'];$_i++ ){
					$_identifier = string_random_word();
					?>
					<tr class="parent" id="model-<?php echo $_item['request_id'];?>">
						<td class="esns <?php echo $_class;?>"><?php echo string_get_word('system_white_space');?></td>
						<td class="esns <?php echo $_class;?>"><?php echo string_get_word('system_white_space');?></td>
						<td class="esns <?php echo $_class;?>" ><input class="esn-numbers" type="text" name="esns[<?php echo $_item['request_id'];?>][]" value="" rel="<?php echo $_identifier?>" id="esn-<?php echo $_identifier?>" alt="<?php echo string_get_word('Please type the ESN');?>" autocomplete="on"/></td>						
						<td class="esns <?php echo $_class;?>" id="esn-asset-<?php echo $_identifier?>"><?php echo string_get_word('system_white_space');?></td>
						<td class="esns <?php echo $_class;?>" id="esn-model-<?php echo $_identifier?>"><?php echo string_get_word('system_white_space');?></td>
						<td class="esns <?php echo $_class;?>" colspan="7"><?php echo string_get_word('system_white_space');?></td>
					</tr>
					<?php }?>
					<!-- END ESNs-->
				<?php $_x++;}?>					
				</tbody>				
				<tfoot>
				
				</tfoot>
			</table>
			</form>
			<!-- ENDS TABLE-->
			<?php if( $_more_results ){?>
			<div class="clear"></div>
			<div id="more<?php echo ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']) ?>" class="morebox">
				<a href="#" class="more" id="<?php echo ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']); ?>"><?php echo string_get_word('Load more');?></a>
				<span id="go-top"><a href="#page-top"><?php echo string_get_word('Go to top');?></a></span>
			</div>
			<?php }?>
		</div>
	</div>
</div>
<!-- Toolbar section -->
<div id="toolbar" class="bottom-multiple" style="">
	<div class="button" style="">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>'sign-out'));?>" class="lsb button-sign-out" id=""><?php echo string_get_word('Sign Out');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('requests',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete Selected');?></a>
			</span>
		</span>
	</div>
</div>
<!-- End Toolbar section -->
</div>
<!-- ENDS CONTENT -->
 <!--MODAL-->
<div class="modal-backdrop" id="modalBackdrop"></div>
<div class="modal" id="customModal">
	<div class="modal-header">
		<h5>Form Validation</h5>
		<button class="close-btn" onclick="closeModal()">×</button>
	</div>
	<div class="modal-body" id="modal-body">
			This is a custom message inside the modal.
	</div>
	<div class="modal-footer">
			<button class="close-btn" onclick="closeModal()">Close</button>
	</div>
</div>
<!--MODAL END-->
<?php
template_load( 'footer' );
?>
<script src="/inventory/templates/telus/javascript/modal.js"></script>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {
		$("#search").focus();
		$('.delete').click(function( e ) {
			e.preventDefault();
			/*Prevent deleting if sign out information is entered*/
			var _error = false;
			$('.esn-numbers').each(function (i,obj) {
				if( $(this).val()!='' ){
					_error = true;
				}
			});
			if( _error ) {
				alert('<?php echo string_get_word('You must sign out devices first and then delete the requests.');?>')
				return false;
			}
			/**/
			if( confirm( '<?php echo string_get_word('Are you sure you want to delete the selected request?');?>' ) )
				location.href = $(this).attr('href');
		});
		/*Sign Out buttons*/
		$('.button-sign-out').each(function() { 
			$(this).click(function( e ) {
				var _error = false;
				$('.red').each(function() { 
					_error = true;
				});
				if( _error ){
					AlertMessage( '<?php echo string_get_word( 'There is at least one error in your list. Correct this and then try again.' );?>' );
					return false;
				}				
				$('#<?php echo _Q_VAR_ACTION;?>').val('<?php echo _Q_ACT_SAVE;?>');
				$('#form-results').submit();
				return false;
			});
		});
		/*Delete batch*/
		$('.button-delete').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('.sel-all').each(function() { if ($(this).is(':checked')){_selection=true;} });
				if( !_selection ){
					AlertMessage( '<?php echo string_get_word( 'system_error_none_selected' );?>' );
					return false;
				}
				/*Prevent deleting if sign out information is entered*/
				var _error = false;
				$('.esn-numbers').each(function (i,obj) {
					if( $(this).val()!='' ){
						_error = true;
					}
				});
				if( _error ) {
					alert('<?php echo string_get_word('You must sign out devices first and then delete the requests.');?>')
					return false;
				}
				/**/
				if( !confirm( '<?php echo string_get_word( 'system_message_batch_delete' );?>' )  ) return false;
				$('#<?php echo _Q_VAR_TASK;?>').val('delete');
				$('#form-results').submit();
				return false;
			});
		});
		/* for each esn input box */
		$('.esn-numbers').each(function (i,obj) {
			/*Blur*/
			$(this).blur(function(event) {
				var _my_id = $(this).val();

				const scriptRegex = /^(?!.*<script>|.*<\/script>).*$/i;
				if(!scriptRegex.test(_my_id)) {
					const errorHtml = `
						<ol>
							<li>Invalid input. Script Tags are not allowed.</li>
						</ol>
					`;
					document.getElementById('modal-body').innerHTML = errorHtml;
					openModal();
					return false;
				}


				var _rel = $(this).attr('rel');
				if( $(this).val()=='' ){
					$('#esn-asset-'+_rel).text('').removeClass("red");
					$('#esn-model-'+_rel).text('').removeClass("red");
				}else{
					var e = jQuery.Event("keypress");
					e.which = 13;
					$(this).trigger(e);
				}
			});
			/**/
			$(this).keypress(function(event) {
				if ( event.key === 'Enter' ) {
					var _my_obj = $(this);
					var _my_id = $(this).val();
					var _rel = $(this).attr('rel');
					event.preventDefault();
					/* We check for duplicates */
					$('.esn-numbers').each(function() {
						if ( _rel != $(this).attr('rel') ){
							if( _my_id == $(this).val() ){
								AlertMessage( 'You already have this asset in the list' );
								$('#esn-'+_rel).val('');
								$('#esn-'+_rel).focus();
								$('#esn-'+_rel).select();
								return false;
							}
						}						
					});
					/* Retrieve model info */
					$.post( 'index.php',{ 'module':'assets','do':'model-info','asset_number':_my_id,'ajax':'true' } , 
						function( data ){
							if( !data.status ){
								AlertMessage(data.message);
								$('#esn-'+_rel).val('');
								$('#esn-'+_rel).focus();
								$('#esn-'+_rel).select();
								return false;
							} else if (data.status_name != 'IN STORAGE') {
								AlertMessage("Asset is not IN STORAGE.  Asset status: "+data.status_name);
								$('#esn-'+_rel).val('');
								$('#esn-'+_rel).focus();
								$('#esn-'+_rel).select();
								return false;
							}else{
								/**/
								if( _my_id != '' ){
									var _parent_model = $('#parent-'+_my_obj.closest(".parent").attr('id')).text();
									if( _parent_model != data.modelname ){
										$('#esn-asset-'+_rel).text( data.vendor_name ).addClass("red");
										$('#esn-model-'+_rel).text( data.modelname ).addClass("red");
									}else{										
										$('#esn-asset-'+_rel).text( data.vendor_name ).removeClass("red");
										$('#esn-model-'+_rel).text( data.modelname ).removeClass("red");
										/**/
										if( data.special ){
											$('#esn-asset-'+_rel).addClass("green");
											$('#esn-model-'+_rel).addClass("green");										
										}
									}
								}
							}
						}, "json"
					)
				}			
			});
		});
	});
})(jQuery);
</script>