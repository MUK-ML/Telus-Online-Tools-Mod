<?php
global $data_assets,$assets_qts;
?>
<div id="" style="">
	<table width="80%" border="0" style="" cellpadding="0" cellspacing="0">
		<tr>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Qty');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Model #');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Vendor');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Return Date');?></b></td>			
			<td width="15%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Business Case');?></b></td>			
			<td width="15%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Comments');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Carrier');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Release');?></b></td>
			<td width="10%" style="padding:0 10px;border-top:0px solid #000;"><b><?php echo string_get_word('Software Release');?></b></td>
		</tr>
		<?php 
		if( count($data_assets)>0 ){
			$_x=0;
			foreach( $data_assets as $_id => $_item ){ 
		?>
		<tr>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['qts'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['modelname'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['vendor_name'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo http_get_var('date_expected_return');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo http_get_var('business_case');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo http_get_var('comments');?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['carrier_name'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['release_name'];?></td>
			<td width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo $_item['software_release'];?></td>
		</tr>		
		<?php
			}
		}else{
		?>
		<tr>
			<td colspan="6" width="" style="padding:0 10px;border-top:1px solid #000;"><?php echo string_get_word('No assets were requested');?></td>
		</tr>				
		<?php }?>
	</table>
	<div class="clear"></div>
</div>