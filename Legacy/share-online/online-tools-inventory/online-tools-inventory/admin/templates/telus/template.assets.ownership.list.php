<?php
global $assets_list;
?>
<div id="" style="">
	<table width="100%" border="0" style="" cellpadding="0" cellspacing="0">
		<tr>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Asset #');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Vendor');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Model #');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Release');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Carrier');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Codename');?></b></td>
			<td width="12%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Commercial Name');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Business Case');?></b></td>
			<td width="11%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Due Date');?></b></td>
		</tr>
		<?php 
		if( count($assets_list)>0 ){
			$_x=0;
			foreach( $assets_list as $_id => $_item ){ 
		?>
		<tr>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['asset_number'];?><?php echo string_get_word('system_white_space');?></td>			
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['vendor_name'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['modelname'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['release_name'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['carrier_name'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['codename'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['commercial_name'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['latest_business_case'];?><?php echo string_get_word('system_white_space');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['date_expected_return'];?><?php echo string_get_word('system_white_space');?></td>
		</tr>		
		<?php
			}
		}else{
		?>
		<tr>
			<td colspan="9" width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo string_get_word('No assets in this list');?></td>
		</tr>				
		<?php }?>
	</table>
	<div class="clear"></div>
</div>