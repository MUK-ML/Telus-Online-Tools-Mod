<?php
/**
* @version $Id: 
* @package 
* @subpackage	Templates
*/
global $preferences;
global $data_tables;
#

template_load( 'header' );

?>   		

			<!-- BREADCRUMB AND MESSAGES -->
			<div class="breadcrumb-wrapper">
				<div class="container-fluid p-3">
					<nav class="breadcrumb-divider" aria-label="breadcrumb">
						<ol class="breadcrumb m-0 ps-3">
							<li class="breadcrumb-item" ><a href="<?php echo http_get_link('index',array('do'=>'main'));?>">Home</a></li>
							<li class="breadcrumb-item">Admin Panel</li>
							<li class="breadcrumb-item active" aria-current="page">System Tables</li>
						</ol>
					</nav>
					
					<?php  if( $message ){ ?>
					<div class="alert alert-warning mt-3">
						<h6 class="alert-heading">System Message</h6>
						<?php echo $message;?>
					</div>					
					<div class="clear"></div>
				<?php }?>			
				</div>					
			</div>	
			<!-- END BREADCRUMB AND MESSAGES -->

			<div class="py-0">
				<div class="container-fluid p-3">
					<!--SYSTEM TABLE-->
					<ul class="list-group mb-3">
						<li class="list-group-item list-group-item-secondary">
							<h6 class="m-0">System Summary</h6>
						</li>
						<li class="list-group-item">
							<div class="container-fluid">
								<div class="row fs-6 py-2">
									<div class="col ">
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('users',array('do'=>'main'));?>">Users</a>
										<i class="bi-three-dots-vertical"></i>
										Active <span class="badge alert-success"><?php echo $data_tables['users']['active'];?></span>
										Inactive <span class="badge alert-danger"><?php echo $data_tables['users']['inactive'];?></span>
									</div>
									<div class="col">
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('system',array('do'=>'user_group'));?>">User Group</a>
										<i class="bi-three-dots-vertical"></i>
										<span class="badge alert-success"><?php echo count($data_tables['user_group']);?></span>
									</div>
								</div>
								
								<div class="row fs-6 py-2">
									<div class="col ">								
										<a class="btn btn-outline-secondary btn-sm" href="<?php echo http_get_link('system',array('do'=>'bookings','filter-status'=>'0','filter-booked_by'=>'0','filter-date_range'=>'0'));?>">Bookings</a>
										<i class="bi-three-dots-vertical"></i>
										
										<a class="link-dark" href="<?php echo http_get_link('system', array('do'=>'bookings','filter'=>'true','filter-booked_by'=>'0','filter-date_range'=>'1','filter-date_range-end'=>date_create(date('m/d/Y'))->modify('-1 days')->format('m/d/Y'),'filter-status'=>'0'));?>">Past</a>
										<span class="badge alert-secondary"><?php echo $data_tables['bookings']['past'];?></span>
									
										<a class="ps-3 link-dark" href="<?php echo http_get_link('system', array('do'=>'bookings','filter'=>'true','filter-booked_by'=>'0','filter-date_range'=>'1','filter-date_range-start'=>date('m/d/Y'),'filter-status'=>'0'));?>">Upcoming</a> 
										<span class="badge alert-success"><?php echo $data_tables['bookings']['upcoming'];?></span>
										
										
										<a class="ps-3 link-dark" href="<?php echo http_get_link('system', array('do'=>'bookings','filter'=>'true','filter-booked_by'=>'0','filter-date_range'=>'0','filter-status'=>'tentative'));?>">Tentative</a> 
										<span class="badge alert-warning"><?php echo $data_tables['bookings']['tentative'];?></span>
										
									</div>
									<div class="col">
										
										
									</div>
								</div>
								<div class="row fs-6 py-2">
									<div class="col">
										Receive Admin Email Notifications
										<i class="bi-three-dots-vertical"></i>
										<?php 
										foreach($data_tables['admin_email']['users'] AS $_key =>  $_uData) { ?>
											<span class="badge alert-secondary"><?php echo $_uData['firstname'].' '.$_uData['lastname'];?></span>
										<?php } ?>
										
									</div>
								</div>
								<div class="row fs-6 py-2">
									<div class="col">
										<form class="row gy-2 gx-2 align-items-center" method="post" action="<?php echo http_get_link('system',array());?>">
											<input type="hidden" name="module" value="system">
											<input type="hidden" name="do" value="application_version_save">
											<input type="hidden" name="token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>">
											<label class="col-auto col-form-label" for="application_version">Application Version</label>
											<div class="col-auto">
												<input class="form-control form-control-sm" id="application_version" name="application_version" value="<?php echo htmlspecialchars((string)$data_tables['application_version'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?>" maxlength="64" required>
											</div>
											<div class="col-auto">
												<button class="btn btn-outline-primary btn-sm" type="submit">Update Version</button>
											</div>
										</form>
									</div>
								</div>
							</div>
						</li>
					</ul>
					<!--SYSTEM TABLE END-->
				</div>
			</div>					
			<?php template_load( 'footer' ); ?>
			<script type="text/javascript" nonce="<?php echo htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');?>">
			$(document).ready(function(){
				
			});
			</script>