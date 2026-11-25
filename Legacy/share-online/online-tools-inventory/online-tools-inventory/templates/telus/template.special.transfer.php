<?php
/**
* @version $Id: template.assets.transfer.php 46 2012-06-08 13:50:03Z x124246 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
*/
global $message,$data_asset,$data_assets,$data_users;
template_javascript_load( array(  ) );
template_load( 'header' );	
template_load( 'navigation' );
#
$_searchable_options = false;
$_extra_url = http_set_query_string($hiddens,array('do','module'));
?>
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="">
	<div class="button" style="">
		<h2><a class="purple back" href="#"><span class="separator"><?php echo string_get_word('Assets');?></span></a>
		<?php echo string_get_word('Transfer Assets');?>		
		 </h2>
	</div>
</div>
<!-- End Toolbar section -->
<div id="internal-wrapper-centered">
	<h1><?php echo string_get_word('');?></h1>
	<div id="form-wrapper">
		<?php  if($message){ ?>
			<div class="error"><?php echo $message;?></div>
		<?php }?>
		<form name="myform" id="myform" action="index.php" method="post" autocomplete="off" />
		<?php echo html_input_hiddens($hiddens);?>
		<div id="tab"><span><?php echo string_get_word('Transfer Assets information');?></span></div>
		<fieldset class="regular" style="height:440px;">
			<p>				
				<label for="asset_number"><?php echo string_get_word('Asset #');?> <?php echo string_get_word('(just for adding more to list)');?><em></em></label><br />
				<input class="medium" type="text" name="asset_number" value="<?php echo $data_asset['asset_number'];?>" id="asset_number" alt="<?php echo string_get_word('Please type the Asset #');?>" maxlength="20" />				
			</p>
			<p>
				<label for="user_id"><?php echo string_get_word('Employee');?><em>*</em></label><br />
				<select id="user_id" name="user_id" class="dropdown required medium" alt="<?php echo string_get_word('Select an employee from the list');?>" >
					<option value="" selected><?echo string_get_word('Select an employee from the list');?></option>
					<?foreach( $data_users as $_id=>$_data ){?>
						<option value="<?php echo $_id;?>" <?echo ( ($_id==$data_asset['user_id'])?'selected':'' );?>><?echo $_data['fullname'];?></option>
					<?}?>
				</select>
				<span class="info" style=""><em></em></span>
			</p>
			<p>				
				<label for="business_case"><?php echo string_get_word('Business Case');?><em></em></label><br />
				<input class="medium" type="text" name="business_case" value="<?php echo $data_asset['business_case'];?>" id="comments" alt="<?php echo string_get_word('Please type a business case');?>" maxlength="255" />				
			</p>
			<p>				
				<label for="comments"><?php echo string_get_word('Comments');?><em></em></label><br />
				<input class="medium" type="text" name="comments" value="<?php echo $data_asset['comments'];?>" id="comments" alt="<?php echo string_get_word('Please type a comment');?>" maxlength="255" />				
			</p>
			<p><?php echo string_get_word('system_white_space');?></p>
			<span class="bold" style="left:340px;position:absolute;top:15px;"><?php echo string_get_word('Asset # list');?></span>
			<span class="pointer" id="list-clear" style="left:765px;position:absolute;top:15px;"><?php echo string_get_word('[ Clear list ]');?></span>
			<span class="pointer <?php echo $_class_hide;?>" id="list-clear" style="left:575px;position:absolute;top:15px;"><span id="asset-counter">0</span> <?php echo string_get_word(' devices');?></span>
			<!-- DYNAMIC ASSET LIST -->
			<div id="asset_list" class="medium" style="">				
				<ul >
					<?php foreach( $data_assets as $_key => $_asset ){?>
					<li>
						<span class="list-item<?php echo ((int)$_asset['special_inventory_id']>0)?' green':'';?>"><?echo $_asset['asset_number'];?></span>
						<span class="list-item-desc"><?echo $_asset['vendor_name'];?> - <?echo $_asset['modelname'];?> - <?echo $_asset['release_name'];?> - <?echo $_asset['carrier_name'];?></span>
						<span class="list-item-delete">x</span>
					</li>				
					<?php } # ENDS for each asset ?>
				</ul>
			</div>
			<!-- END DYNAMIC ASSET LIST -->
			<div class="button">
				<span class="ds">
					<span class="lsbb">
						<input class="lsb" id="submit" type="submit" value="<?php echo string_get_word('Submit');?>" />
					</span>
				</span>
				<span class="ds">
					<span class="lsbb">
						<a href="<?php echo http_get_link('special',array('do'=>'main'),$_extra_url);?>" class="lsb button-cancel" id=""><?php echo string_get_word('Cancel');?></a>
					</span>
				</span>
			</div>
		</fieldset>
		</form>
		<div><hr class="clear"/></div>
		<div id="information">
			<p align="justify">
				
			</p>
		</div>	
	</div>		
</div>		
</div>
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {	
	window.addEvent('domready', function(){
		var _error = false;
		var _models_list = [<?echo json_encode($data_models_list);?>];	
		/**/
		(function($) {			
			/**/
			$('#myform').submit(function() {
				_error = false;
				/*Each required field*/
				$(".required").each(function (i,obj) {
					if( $(this).val() == '' ){						
						AlertMessage( $(this).attr('alt') );
						$(this).focus();						
						_error = true;
						return false;
					}						
				});
				/* If we have some info in the asset number field we move it to the list first */
				if( $('#asset_number').val() != '' ){
					var e = jQuery.Event("keypress", { key: 'Enter' });
					$("#asset_number").trigger(e);				
				}
				/* Get all the list of assets */
				$('.list-item').each(function (i,obj) {
					$('#assets_list').val( $('#assets_list').val() + $(this).text() + "|" );
				});
				if( !_error ){
					if ( $('#assets_list').val() == '' ){
						AlertMessage( 'Please add at least one Asset #' );
						$('#asset_number').focus();
						_error = true;
					}
				}
				/**/
				if( _error == true ) return false;				
				return true;
			});
			/**/
			$("#asset_number").keypress(function(event) {
				if ( event.key === 'Enter' ) {
					var _my_id = $(this).val();
					event.preventDefault();
					/* Retrieve model info */
					$.post( 'index.php',{ 'module':'special','do':'model-info','asset_number':_my_id,'ajax':'true' } , 
						function( data ){
							if( !data.status ){
								AlertMessage(data.message);
								return false;
							}else{
								/**/
								if( _my_id != '' ){
									var _special = '';
									if( data.special ){ _special = ' green'; }
									$('#asset_list ul').prepend("<li><span class=\"list-item"+_special+"\">"+ _my_id +"</span><span class=\"list-item-desc\"> "+data.vendor_name+" - "+data.modelname+" - "+data.release_name+" - "+data.carrier_name+"</span><span class=\"list-item-delete\">x</span></li>");
								}
								/* Delete icons */
								$('.list-item-delete').each(function (i,obj) {
									$(this).click(function (e) {
										$(this).parent('li').remove();
										$('#asset-counter').text($('.list-item').length);
									});
								});
								$('#asset-counter').text($('.list-item').length);							
							}
						}, "json"
					)
					$(this).val('');
				}			
			});	
			/* Delete icons */
			$('.list-item-delete').each(function (i,obj) {
				$(this).click(function (e) {
					$(this).parent('li').remove();
					$('#asset-counter').text($('.list-item').length);
				});
			});
			/* Clear list */
			$('#list-clear').click(function (e) {
				$('.list-item-delete').each(function (i,obj) {
					$(this).trigger('click');
				});
			});
			$('#asset-counter').text($('.list-item').length);
		})(jQuery);
	});
})(document.id);
</script>