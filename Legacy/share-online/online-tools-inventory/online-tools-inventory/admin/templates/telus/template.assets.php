<?php
/**
* @version $Id: template.assets.php 52 2013-09-17 19:46:11Z x119808 $
* @package Inventory V2
* @subpackage	Templates
* @author	Alexander Guevara
* Assets template
*/
#
global $hiddens_export,$pagination,$preferences,$message,$data_search,$data_assets,$data_models,$data_vendors,$data_tech,$data_types,$data_carriers,$data_releases;
global $data_users,$data_groups,$data_status;
#

template_load( 'header' );
template_load( 'navigation' );
$_next_page = ((int)http_get_var(_Q_VAR_PAGE)+(int)$preferences['results_per_page']);
$_extra_url = array(
	_Q_VAR_PAGE 			=> http_get_var(_Q_VAR_PAGE),
	_Q_VAR_ORDER 			=> http_get_var(_Q_VAR_ORDER),
	_Q_VAR_SEARCHBOX 	=> http_get_var(_Q_VAR_SEARCHBOX),
	'task_search'				=> (string)http_get_var('task_search'),
	's_vendor_id' 			=> $data_search['s_vendor_id'],
	's_user_id' 				=> $data_search['s_user_id'],
	's_tech_id' 				=> $data_search['s_tech_id'],
	's_type_id' 				=> $data_search['s_type_id'],
	's_carrier_id' 			=> $data_search['s_carrier_id'],
	's_model_id' 				=> $data_search['s_model_id'],
	's_release_id' 			=> $data_search['s_release_id'],
	's_special_id' 			=> $data_search['s_special_id'],
	's_status_id' 			=> $data_search['s_status_id'],
	's_business_case' 	=> $data_search['s_business_case'],
	's_date_given_out' 	=> $data_search['s_date_given_out'],
	's_date_given_out_condition' 	=> $data_search['s_date_given_out_condition'],
	's_date_expected_return' 			=> $data_search['s_date_expected_return'],
	's_date_expected_return_condition' => $data_search['s_date_expected_return_condition']	
);
#Some variables
$_f_cols 		= $parent->_f_columns;
$_f_default = (int)$parent->_f_default;	
$_f_order 	= $parent->_f_order;
?>
<?php  if($message){ ?>
		<br class="clear" />
		<div class="error"><?php echo $message;?></div>
	<?php }?>
<!-- STARTS CONTENT -->
<div id="content" style="">
<!-- Toolbar section -->
<div id="toolbar" style="height:45px;">
	<div class="button" style="margin-top:-5px;">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>_Q_ACT_NEW));?>" class="lsb button-new" id=""><?php echo string_get_word('New');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'edit-batch'));?>" class="lsb button-edit-batch" id=""><?php echo string_get_word('Edit');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'sign-out'));?>" class="lsb button-sign-out" id=""><?php echo string_get_word('Sign Out');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'returns'));?>" class="lsb button-returns" id=""><?php echo string_get_word('Return');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'ownership') );?>" class="lsb button-ownership" id=""><?php echo string_get_word('Change Ownership');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'transfer') );?>" class="lsb button-transfer" id=""><?php echo string_get_word('Transfer');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'vendor') );?>" class="lsb button-vendor" id=""><?php echo string_get_word('Return to Vendor');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'disposal') );?>" class="lsb button-disposal" id=""><?php echo string_get_word('Disposal');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'extend') );?>" class="lsb button-extend" id=""><?php echo string_get_word('Extend');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href='<?php echo http_get_link("assets",array("do"=>"asset-export","extra_url"=> json_encode($hiddens_export) ));?>' class="lsb button-export-disabled" id=""><?php echo string_get_word('Export');?></a>					
			</span>
		</span>
	</div>	
	<div id="search-section" style="float: right;margin-top: 3px;">
		<form action="<?php echo http_get_link('assets',array('do'=>'main'));?>" method="post">
		<div style="" class="ds">
			<input style="float: left;" size="20" value="" title="Type your search term" class="search default" name="<?php echo _Q_VAR_SEARCHBOX;?>" id="<?php echo _Q_VAR_SEARCHBOX;?>" maxlength="2048" autocomplete="off">
			<span class="ds" style="float:left;margin-top:-2px;">
				<span class="lsbb">
					<input type="submit" onclick="this.checked=1" class="lsb" value="<?php echo string_get_word('Search');?>" name="btnG">						
				</span>
			</span>
		</div>
		</form>
	</div>	
</div>
<!-- End Toolbar section -->
<!-- ADVANCED SEARCH -->
<div id="advanced-search-section" style="">
	<div id="form-wrapper">
	<form name="form-advanced-search" id="form-advanced-search" action="<?php echo http_get_link('assets',array('do'=>'main'));?>" method="post">
	<input type="hidden" name="task_search" id="task_search" value="advanced" />
	<input type='hidden' name='token' value='<?php echo $_SESSION['csrf_token'];?>' />
	<div style="margin-top:10px;margin-bottom:-40px;" class="">
		<div id="tab" style="cursor:pointer;">
			<span class="arrow-down" id="toggle"><?php echo string_get_word('Advanced Search');?></span>
			<div class="" id="pagination" style=""><?php echo (int)$pagination['total'];?> <?php echo string_get_word('Total Results');?></div>
		</div>
		<fieldset id="advanced-form" class="" style="">
		<p>
		<select id="s_vendor_id" name="s_vendor_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select vendor from the list');?>" >
			<option value="0"><?php echo string_get_word('Vendor');?></option>
			<?php foreach( $data_vendors as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_vendor_id'])?'selected':'' );?>><?php echo $_data['vendor_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_tech_id" name="s_tech_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Technology');?></option>
			<?php foreach( $data_tech as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_tech_id'])?'selected':'' );?>><?php echo $_data['tech_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_type_id" name="s_type_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Unit Type');?></option>
			<?php foreach( $data_types as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_type_id'])?'selected':'' );?>><?php echo $_data['type_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_carrier_id" name="s_carrier_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Carrier');?></option>
			<?php foreach( $data_carriers as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_carrier_id'])?'selected':'' );?>><?php echo $_data['carrier_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_release_id" name="s_release_id" class="dropdown small left chain reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Release');?></option>
			<?php foreach( $data_releases as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_release_id'])?'selected':'' );?>><?php echo $_data['release_name'];?></option>
			<?php }?>
		</select>	
		<select id="s_model_id" name="s_model_id" class="dropdown small reset" alt="<?php echo string_get_word('Select from the list');?>" >
			<option value="0"><?php echo string_get_word('Models');?></option>
			<?php foreach( $data_models as $_id=>$_data ){?>
				<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_model_id'])?'selected':'' );?>><?php echo $_data['modelname'];?></option>
			<?php }?>
		</select>	
		</p>
		<p>
			<select id="s_user_id" name="s_user_id" class="dropdown small left reset" alt="<?php echo string_get_word('Select employee from the list');?>" >
				<option value="0"><?php echo string_get_word('Employee');?></option>
				<?php foreach( $data_users as $_id=>$_data ){?>
					<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_user_id'])?'selected':'' );?>><?php echo $_data['fullname'];?></option>
				<?php }?>
			</select>	
			<select id="s_special_id" name="s_special_id" class="dropdown small left reset" alt="<?php echo string_get_word('Select Special Inventory from the list');?>" >
				<option value="0"><?php echo string_get_word('Special Inventory');?></option>
				<?php foreach( $data_groups as $_id=>$_data ){?>
					<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_special_id'])?'selected':'' );?>><?php echo $_data['special_inventory_name'];?></option>
				<?php }?>
			</select>	
			<select id="s_status_id" name="s_status_id" class="dropdown small left reset" alt="<?php echo string_get_word('Select status from the list');?>" >
				<option value="0"><?php echo string_get_word('Status Name');?></option>
				<?php foreach( $data_status as $_id ){?>
					<option value="<?php echo $_id;?>" <?php echo ( ($_id==$data_search['s_status_id'])?'selected':'' );?>><?php echo $_id;?></option>
				<?php }?>
			</select>
			<select id="s_date_given_out_condition" name="s_date_given_out_condition" class="dropdown small left reset" alt="" style="width:auto !important;" >
				<option value="eq" <?php echo ( $data_search['s_date_given_out_condition']=='eq' )?'selected':'';?>><?php echo string_get_word('=');?></option>
				<option value="gt" <?php echo ( $data_search['s_date_given_out_condition']=='gt' )?'selected':'';?>><?php echo string_get_word('>');?></option>
				<option value="lt" <?php echo ( $data_search['s_date_given_out_condition']=='lt' )?'selected':'';?>><?php echo string_get_word('<');?></option>
			</select>
			<input class="required small left reset" style="width:120px !important;" type="date" name="s_date_given_out" value="<?php echo $data_search['s_date_given_out'];?>" id="s_date_given_out" alt="<?php echo string_get_word('');?>" />			
			<select id="s_date_expected_return_condition" name="s_date_expected_return_condition" class="dropdown small left reset" alt="" style="width:auto !important;" >
				<option value="eq" <?php echo ( $data_search['s_date_expected_return_condition']=='eq' )?'selected':'';?>><?php echo string_get_word('=');?></option>
				<option value="gt" <?php echo ( $data_search['s_date_expected_return_condition']=='gt' )?'selected':'';?>><?php echo string_get_word('>');?></option>
				<option value="lt" <?php echo ( $data_search['s_date_expected_return_condition']=='lt' )?'selected':'';?>><?php echo string_get_word('<');?></option>
			</select>
			<input class="required small left reset" style="width:120px !important;" type="date" name="s_date_expected_return" value="<?php echo $data_search['s_date_expected_return'];?>" id="s_date_expected_return" alt="<?php echo string_get_word('');?>" />				
			<input class="required small reset" style="" type="text" name="s_business_case" value="<?php echo $data_search['business_case'];?>" id="s_business_case" alt="<?php echo string_get_word('');?>" title="Business case" />
		</p>
		<p>
			<div style="margin:0 0 0 12px;" class="ds">
				<span class="ds" style="">
					<span class="lsbb">
						<input type="submit" class="lsb" value="<?php echo string_get_word('Advanced Search');?>" name="btnGAdv">
					</span>
				</span>
				<span class="ds" style="">
					<span class="lsbb">
						<input type="reset" class="lsb" value="<?php echo string_get_word('Reset');?>" name="button-reset" id="button-reset">
					</span>
				</span>
			</div>		
		</p>
		</fieldset>
	</div>
	</form>
	</div>
</div>
<!-- END ADVANCED SEARCH -->
<div id="internal-wrapper">
	<div id="content-list-wrapper">
		<div id="content-list" class="">	
			<form name="form-results" id="form-results" action="<?php echo http_get_link('assets',array());?>" method="post">
			<input type="hidden" name="<?php echo _Q_VAR_ACTION;?>" id="<?php echo _Q_VAR_ACTION;?>" value="<?php echo _Q_ACT_BATCH;?>" />
			<input type="hidden" name="<?php echo _Q_VAR_TASK;?>" id="<?php echo _Q_VAR_TASK;?>" value="" />		
			<!-- STARTS TABLE -->
			<table border="0" width="" cellpadding="0" cellspacing="0">
				<thead>
					<th width="2%" class="center"><input type="checkbox" name="sel-all-trigger" id="sel-all-trigger" class="" /></th>
					<th width="3%"><?php echo string_get_word('system_white_space');?></th>
					<th width="11%" class="<?php echo app_order_icon( 1,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 1,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Asset #');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 2,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 2,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Vendor');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 3,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 3,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Model #');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 11,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 11,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Release');?></a></th>
					<th width="5%" class="<?php echo app_order_icon( 4,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 4,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Carrier');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 5,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 5,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Codename');?></a></th>
					<th width="7%" class="<?php echo app_order_icon( 6,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 6,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Commercial');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 7,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 7,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Status');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 8,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 8,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Employee');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 9,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 9,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Signed Out');?></a></th>
					<th width="6%" class="<?php echo app_order_icon( 10,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 10,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Return');?></a></th>
					<th width="8%" class="<?php echo app_order_icon( 12,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 12,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('Business');?></a></th>
					<th width="8%" class="<?php echo app_order_icon( 13,$_f_cols,$_f_default,$_f_order );?>"><a href="<?php echo http_order_link( 13,$_f_cols,$_f_default,$_f_order,$_extra_url );?>" class="order-link" id="" title="" alt=""><?php echo string_get_word('S/W Release');?></a></th>
					<th width="5%"><?php echo string_get_word('Actions');?></th>
				</thead>
				<?php echo html_input_hiddens($hiddens);?>
				<tbody id="content-grid" name="content-grid">
				<?php $_x=1;foreach( $data_assets as $_id => $_item ){?>
				<?php $_class = (++$x%2)?'even':'odd'?>
				<?php
					if( (int)$_item['special_inventory_id']>0 ){
						$_class .= ' green';
					}
				?>				
					<tr class="info-details">
						<td class="center <?php echo $_class;?>"><input type="checkbox" name="sel-all[]" id="sel-all-<?php echo $_item['asset_id'];?>" class="sel-all" value="<?php echo $_item['asset_id'];?>" /></td>
						<td class="<?php echo $_class;?>">
							<span class="icons">
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['comments']?'comments.png':'comments-grey.png' ));?>" alt="<?php echo string_get_word('Sign Out');?>" title="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" alt="<?php echo ( $_item['comments']?$_item['comments']:'' );?>" />						
								<img class="tooltip" src="<?php echo html_get_template_image(( $_item['unlocked']?'unlock.png':'lock.png' ));?>" alt="<?php echo string_get_word('Locked / Unlocked');?>" title="<?php echo ( $_item['unlocked']?'Unlocked':'Locked' );?>" alt="<?php echo ( $_item['unlocked']?$_item['unlocked']:'' );?>" />						
							</span>
						</td>
						<td class="<?php echo $_class;?>"><?php echo $_item['asset_number'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['vendor_name'];?></span></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['modelname'];?></td>
						<td class="<?php echo $_class;?>"><?php echo $_item['release_name'];?></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['carrier_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( !empty( $_item['codename'] )?$_item['codename']:'N/A' );?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['commercial_name'];?></span></td>						
						<td class="<?php echo $_class;?>"><span class="" style="display: inline-block;word-wrap: break-word"><?php echo $_item['status_name'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo $_item['fullname'];?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( $_item['date_last_given_out'] != '0000-00-00'?$_item['date_last_given_out']:'');?></span></td>
						<td class="<?php echo $_class;?>"><span class=""><?php echo ( $_item['date_expected_return'] != '0000-00-00'?$_item['date_expected_return']:'');?></span></td>						
						<td class="<?php echo $_class;?>"><span class="" style="width: 90px;display: inline-block;word-wrap: break-word"><?php echo $_item['latest_business_case'];?></span></td>
						<td class="<?php echo $_class;?>"><span class="" style="width: 90px;display: inline-block;word-wrap: break-word"><?php echo $_item['software_release'];?></span></td>						
						<td class="center <?php echo $_class;?>">
							<span class="icons">
							<?php if( $_item['status_name']==='IN STORAGE' ){?>
							<a href="<?php echo http_get_link('assets',array_merge( array('do'=>'sign-out','id'=>$_item['asset_id']),$_extra_url));?>"><img src="<?php echo html_get_template_image('icon-sign-out.png');?>" alt="<?php echo string_get_word('Sign Out');?>" title="<?php echo string_get_word('Sign Out');?>"/></a>
							<?php }else{?>
							<a href="<?php echo http_get_link('assets',array_merge( array('do'=>'returns','id'=>$_item['asset_id']),$_extra_url));?>"><img src="<?php echo html_get_template_image('return.png');?>" alt="<?php echo string_get_word('Return Device');?>" title="<?php echo string_get_word('Return Device');?>"/></a>
							<?php }?>
							<a href="<?php echo http_get_link('assets',array_merge( array('do'=>_Q_ACT_EDIT,'id'=>$_item['asset_id']),$_extra_url));?>"><img src="<?php echo html_get_template_image('icon-edit.png');?>" alt="<?php echo string_get_word('Edit');?>" title="<?php echo string_get_word('Edit');?>"/></a>
							<a href="<?php echo http_get_link('assets',array('do'=>_Q_ACT_DEL,'id'=>$_item['asset_id'],'token'=>$_SESSION['csrf_token']));?>" class="delete"><img src="<?php echo html_get_template_image('icon-trash.png');?>" alt="<?php echo string_get_word('Delete');?>" title="<?php echo string_get_word('Delete');?>"/></a>
							</span>
						</td>
					</tr>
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
<div id="toolbar" style="height:45px;">
	<div class="button" style="margin-top:-5px;">
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>_Q_ACT_NEW));?>" class="lsb button-new" id=""><?php echo string_get_word('New');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'edit-batch'));?>" class="lsb button-edit-batch" id=""><?php echo string_get_word('Edit');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'sign-out'));?>" class="lsb button-sign-out" id=""><?php echo string_get_word('Sign Out');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'returns'));?>" class="lsb button-returns" id=""><?php echo string_get_word('Return');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'ownership') );?>" class="lsb button-ownership" id=""><?php echo string_get_word('Change Ownership');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'transfer') );?>" class="lsb button-transfer" id=""><?php echo string_get_word('Transfer');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'vendor') );?>" class="lsb button-vendor" id=""><?php echo string_get_word('Return to Vendor');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'disposal') );?>" class="lsb button-disposal" id=""><?php echo string_get_word('Disposal');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>'extend') );?>" class="lsb button-extend" id=""><?php echo string_get_word('Extend');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href="<?php echo http_get_link('assets',array('do'=>_Q_ACT_BATCH));?>" class="lsb disabled button-delete" id=""><?php echo string_get_word('Delete');?></a>
			</span>
		</span>
		<span class="ds">
			<span class="lsbb">					
				<a href='<?php echo http_get_link("assets",array("do"=>"asset-export","extra_url"=> json_encode($hiddens_export) ));?>' class="lsb button-export-disabled" id=""><?php echo string_get_word('Export');?></a>	
			</span>
		</span>
	</div>
</div>
<!-- End Toolbar section -->
</div>
<!-- ENDS CONTENT -->

<?php
template_load( 'footer' );
?>
<script type="text/javascript">
(function($) {
	$(document).ready(function() {
		<?php if( (int)http_get_var('s_model_id')>0 ){ ?>
		var _selected_model_id = <?php echo (int)http_get_var('s_model_id') ?>;
		<?php }?>
		$("#search").focus();
		$('.delete').click(function( e ) {
			e.preventDefault();
			if( confirm( '<?php echo string_get_word('Are you sure you want to delete the selected asset?');?>' ) )
				location.href = $(this).attr('href');
		});
		/*Edit batch*/
		$('.button-edit-batch').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('.sel-all').each(function() { if ($(this).is(':checked')){_selection=true;} });
				if( !_selection ){
					AlertMessage( '<?php echo string_get_word( 'system_error_none_selected' );?>' );
					return false;
				}
				$('#<?php echo _Q_VAR_ACTION;?>').val('edit-batch');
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
				if( !confirm( '<?php echo string_get_word( 'system_message_batch_delete' );?>' )  ) return false;
				$('#<?php echo _Q_VAR_TASK;?>').val('delete');
				$('#form-results').submit();
				return false;
			});
		});
		/*Sign Out*/
		$('.button-sign-out').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('sign-out');
				$('#form-results').submit();
				return false;
			});
		});
		/*Ownership*/
		$('.button-ownership').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('ownership');
				$('#form-results').submit();
				return false;
			});
		});
		/*Transfer*/
		$('.button-transfer').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('transfer');
				$('#form-results').submit();
				return false;
			});
		});
		/*Return to vendor*/
		$('.button-vendor').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('vendor');
				$('#form-results').submit();
				return false;
			});
		});
		/*disposal*/
		$('.button-disposal').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('disposal');
				$('#form-results').submit();
				return false;
			});
		});
		/*extend*/
		$('.button-extend').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('extend');
				$('#form-results').submit();
				return false;
			});
		});
		/*Return*/
		$('.button-returns').each(function() { 
			$(this).click(function( e ) {
				e.preventDefault();
				var _selection=false;
				$('#<?php echo _Q_VAR_ACTION;?>').val('returns');
				$('#form-results').submit();
				return false;
			});
		});
		/*Reset form*/
		$('#button-reset').click(function( e ) {
			e.preventDefault();
			$('#form-advanced-search').find('select.reset').prop('selectedIndex', 0);
			$('#form-advanced-search').find('input[type=text].reset, input[type=date].reset').val('');
			$('#s_vendor_id').trigger('change');
			return true;
		});
		/*Advanced Search*/
		$('#toggle').click(function( e ) {
			$('#advanced-form').toggle();
			return false;
		});
		/* Chaining dropdowns for models */
		$('.chain').each(function() { 
			$(this).change(function( e ) {
				/*Define variables*/
				var _vendor = $('#s_vendor_id').val();
				var _tech = $('#s_tech_id').val();
				var _type = $('#s_type_id').val();
				var _carrier = $('#s_carrier_id').val();
				var _release = $('#s_release_id').val();
				/**/
				var el = $('#s_model_id');
				el.get(0).options.length = 0;
				el.get(0).options[0] = new Option("<?php echo string_get_word('Models');?> ", "0"); 				
				var bodyContent = $.ajax({
					url: "index.php",
					global: false,
					type: "POST",
					data: {
						'module':'assets'
						,'do':'search-dropdowns'
						,'s_vendor_id':_vendor
						,'s_tech_id':_tech
						,'s_type_id':_type
						,'s_carrier_id':_carrier
						,'s_release_id':_release
						,'ajax':'true' 
					},
					dataType: "json",
					async:false,
					success: function(msg){
						$.each( msg.models ? JSON.parse(msg.models) : {} , function( index,cat ) {
							el.get(0).options[el.get(0).options.length] = new Option(cat, index);								
							<?php if( (int)http_get_var('s_model_id')>0 ){ ?>
							if( index == _selected_model_id ){
								$("#s_model_id").val(_selected_model_id);
								_selected_model_id = -1;
							}
							<?php } ?>						
						});						
					}
				});	
			});			
		});		
		/* Triggers the chaining action */
		$("#s_vendor_id").trigger('change');	
	});
})(jQuery);    
</script>