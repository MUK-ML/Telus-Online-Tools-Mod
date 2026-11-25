<?php
/**
* @version $Id: template.index.php 40 2012-11-13 16:16:37Z t864604 $
* @package AppName
* @subpackage	Templates
* @author	Alexander Guevara
* Index template
*/
#
global $preferences;
global $data_projects;
#
template_javascript_load( array( _JS_FILE_JQUERY_QTIPS ) );
template_css_load( array( 'jquery.qtip.min.css' ),_JS_FILE_JQUERY_QTIPS );	
template_load( 'header' );	
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_more_results = ( ( $pagination['from'] >= $pagination['total_pages'] ) || (bool)$pagination['from'] )?false:false;
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
$_extra_url = array();
?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="height:45px;">
	<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){ ?>
	<div class="button" style="">
		<div class="button">
			<span class="ds">
				<span class="">					
					<a href="<?php echo http_get_link('project',array('do'=>'main'));?>" class="lsb blue" id="new" title="Here"><?php echo string_get_word('Add New Project');?></a>
				</span>
			</span>
		</div>	
	</div>
	<?php }?>
	<div id="search-section" style="">
		<form action="<?php echo http_get_link('index',array('do'=>'main'));?>" method="post">
		<div style="" class="ds">
			<input style="" size="20" value="" title="Type your search term" class="search default" name="<?php echo _Q_VAR_SEARCHBOX;?>" id="<?php echo _Q_VAR_SEARCHBOX;?>" maxlength="100" autocomplete="off">
			<span class="ds" style="float:right;margin-top:0px;">
				<span class="lsbb">
					<input type="submit" onclick="this.checked=1" class="lsb" value="<?php echo string_get_word('Search');?>" name="btnG">						
				</span>
			</span>
		</div>
		</form>
	</div>	
</div>
<!-- End Toolbar section -->
<!-- Starts Page Navigation  -->
<div id="nav-numbers" style="">
	<div class="right" id="pagination" style=""><?php echo (int)$pagination['total'];?> <?php echo string_get_word('Total Results');?> - Go To page: <?php echo html_merge_pagination( $pagination );?></div>
</div>	
<div class="clear"></div>
<!-- End Page Navigation  -->
<div id="internal-wrapper">
	<?php  if($message){ ?>
		<div class="error"><?php echo $message;?></div>
		<div class="clear"></div>
	<?php }?>
	<div id="content-list-wrapper">
		<form name="form-results" id="form-results" action="<?php echo http_get_link('index',array());?>" method="post">
		<input type="hidden" name="<?echo _Q_VAR_ACTION;?>" id="<?echo _Q_VAR_ACTION;?>" value="<?echo _Q_ACT_BATCH;?>" />
		<input type="hidden" name="<?echo _Q_VAR_TASK;?>" id="<?echo _Q_VAR_TASK;?>" value="" />
		<input type="hidden" name="<?echo _Q_VAR_ID;?>" id="<?echo _Q_VAR_ID;?>" value="0" />
		<div id="content-list" class="">		
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%" class="center"><?php echo string_get_word('system_white_space');?></th>					
					<th width="2%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
					<th width="5%" class="center"><?php echo string_get_word('system_white_space');?></th>
					<th width="15%" class="<?echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?></a></th>
					<th width="25%" class="<?echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Project Name');?></a></th>
					<th width="10%" class="<?echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model');?></a></th>
					<th width="15%" class="<?echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?echo http_order_link( 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('OEM Codename');?></a></th>
					<th width="10%" class="<?echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"><a href="<?echo http_order_link( 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Tier');?></a></th>
					<th width="10%" class="<?echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"><a href="<?echo http_order_link( 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Date');?></a></th>
					<th width="5%"  class="center"><?php echo string_get_word('Actions');?></th>
				</thead>
				<tbody id="content-grid" name="content-grid">
				<?php 
					/**
					* If we have project we show the summary					
					*/
					if( count($data_projects) > 0 ){
					$_x=1;
					foreach( $data_projects as $_id => $_item ){
				?>
				<? 
				/**/
				$_class = (++$x%2)?'even':'odd';
				/**/
				$_pct = json_decode( $_item['percentage_completion'], true);
				?>
					<tr class="info-details" rel="<?php echo http_get_link('charters',array('do'=>'main','id'=>$_item['project_id']));?>">
						<td class="center <?php echo $_class;?>"><?php echo ( ( $_item['draft'] ) ? '<span class="pc-draft">Draft</span>' : string_get_word('system_white_space') ); ?></td>
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['project_id'];?>" class="sel-all" value="<?php echo $_item['project_id'];?>" /></td>
						<td class="center <?php echo $_class;?>">
							<div class="meter-wrap">
								<div class="meter-value" style="background-color: #0a0; width: <?php echo round( $_pct['total_pct'] );?>%;">
									<div class="meter-text"><?php echo round( $_pct['total_pct'] );?><?php echo string_get_word('%');?></div>
								</div>
							</div>
						</td>
						<td class="link pointer <?php echo $_class;?>"><?php echo $_item['vendor_name'];?></td>
						<td class="link pointer <?php echo $_class;?>"><?php echo $_item['project_name'];?></td>
						<td class="link pointer <?php echo $_class;?>"><?php echo $_item['model_name'];?></td>
						<td class="link pointer <?php echo $_class;?>"><?php echo $_item['oem_codename'];?></td>
						<td class="link pointer <?php echo $_class;?>"><?php echo $_item['tier_name'];?></td>
						<td class="link pointer <?php echo $_class;?>"><?php echo $_item['submission_date'];?></td>
						<td class="center <?php echo $_class;?>">
							<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){ ?>
							<a href="#" rel="<?php echo (int)$_item['project_id'];?>" class="delete"><span class="button-delete" id="button-delete-<?php echo $_item['project_id'];?>"><?php echo string_get_word('system_white_space');?></span></a>
							<?php }?>
							<!--<a href="<?php echo http_get_link( 'export',array( _Q_VAR_AJAX=>false, _Q_VAR_ACTION=>'save', _Q_VAR_ID=>(int)$_item['project_id'], _Q_VAR_EXPORT_TYPE=>config_load('export_file_excel'), _Q_VAR_EXPORT_MODULE=> 'charter' ) );?>" rel="<?php echo (int)$_item['project_id'];?>" class="export"><span class="button-export" id="button-export-<?php echo $_item['project_id'];?>"><?php echo string_get_word('system_white_space');?></span></a>-->
						</td>
					</tr>
				<?php 
						$_x++;
					}#End For ecah project
					}else{					
					?>
					<tr class="info-details" rel="">
						<?php if( (bool)$preferences['group_preferences']['projects']['add'] === true ){ ?>
						<td class="link pointer even center bold" colspan="10"><?php echo string_get_word('Click on the "Add New Project" button above to create a new Project Charter');?></td>
						<?}else{?>
						<td class="even center bold" colspan="10"><?php echo string_get_word('Sorry, there are no projects to display.');?></td>
						<?}?>
					</tr>
					<?php
					}
				?>					
				</tbody>
				<tfoot>
				
				</tfoot>
			</table>
			</form>
			<!-- ENDS TABLE-->
	</div>
</div>
</div>
<div id="dialog-confirm" title="Delete Project" class="">
	<p>
		<span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 20px 0;"></span>
		<?php echo string_get_word( 'Are you sure you want to delete the selected project?' ) ;?>
	</p>
</div>
<!-- ENDS CONTENT -->
<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {	
		$("#search").focus();
		/**/
		$('a.delete').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				$('#<?echo _Q_VAR_ID;?>').val( $(this).attr('rel') );
				_dialog.dialog('open');
				return false;
			});
		});
		/**/
		$('td.link').each(function() { 
			$(this).click(function( e ) {
				document.location.href = $(this).parent().attr('rel');
				return false;
			});
		});
	});
	$( "span.pc-draft" ).button({
		icons: {
			primary: "ui-icon-document-b"
		},
		text: false,
		disabled: false,
		label: '<?php echo string_get_word('Drafted project');?>'
	});
	$( "span.button-delete" ).button({
		icons: {
			primary: "ui-icon-trash"
		},
		text: false,
		disabled: false,
		label: '<?php echo string_get_word('Delete');?>'
	});	
	$( "span.button-export" ).button({
		icons: {
			primary: "ui-icon-note"
		},
		text: false,
		disabled: false,
		label: '<?php echo string_get_word('Export');?>'
	});	
	/**
	* Init Tooltip
	*/
	$('#new').qtip(
	{			
		content: {
			text: "<?php echo string_get_word('Click on this button to create a new Project Charter');?>",					
		},
		position: {
			adjust: {
				method: "flip flip",
				x: 5
			},
			my: "left center",
			at: "right center",
			viewport: $(window)
		},
		hide: {
			event: ''
		},
		show: {
			event: ''
		},	
			style: {
			classes: "ui-tooltip-rounded"
		}
	});
	/**/				
	_dialog = $( "#dialog-confirm" ).dialog({
		autoOpen: false,
		resizable: false,
		height:150,
		modal: true,
		buttons: {
			"Yes, I am sure": function() {						
				$( this ).dialog( "close" );
					$('#<?echo _Q_VAR_ACTION;?>').val('<?echo _Q_ACT_DEL;?>');					
					$('#<?echo _Q_VAR_TASK;?>').val('single');
					$('#form-results').submit();
			},
			Cancel: function() {
				$( this ).dialog( "close" );
			}
		}
	});
	<?php if( count($data_projects) < 1 ){?>
	$('#new').qtip('show');
	<?php }?>
})(jQuery);
</script>