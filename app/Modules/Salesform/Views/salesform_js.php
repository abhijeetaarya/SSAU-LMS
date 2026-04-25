<script>
(function(){
	// Safe wrapper — waits for AppOffcanvas if not loaded yet
	function safeOffcanvas(opts){
		if(typeof AppOffcanvas !== 'undefined'){
			AppOffcanvas.open(opts);
		} else {
			var tries = 0;
			var poll = setInterval(function(){
				if(typeof AppOffcanvas !== 'undefined'){ clearInterval(poll); AppOffcanvas.open(opts); }
				if(++tries > 100){ clearInterval(poll); console.error('AppOffcanvas not loaded'); }
			}, 50);
		}
	}

	const salesform 	= $('#salesform');
	const SALES = {
		leadId   : window.SF_LEAD_ID,
		sections : window.SF_SECTIONS || [],
		perm     : window.SF_PERM || {},
		cache    : {},
		xhr      : {},
		loaded   : new Set(),
	};
	
	SALES.checkProductDependencies = function(){
		// container might be inside the section - ensure exists
		if(!$('#dependency_alerts').length){
		  $('#existing_product_rows').before('<div id="dependency_alerts" class="mb-2"></div>');
		}

		// remove previous highlighting
		$('.product_row').removeClass('dep-offender');

		// collect rows from current DOM
		const items = [];
		$('.product_row').each(function(){
		  const row = $(this).attr('data-prow');
		  items.push({
			row: row,
			pid:  $('[name="pid_'+row+'"]').val()  || '',
			pbid: $('[name="pbid_'+row+'"]').val() || '',
			psid: $('[name="psid_'+row+'"]').val() || '',
			pmid: $('[name="pmid_'+row+'"]').val() || ''
		  });
		});

		// If nothing selected, clear alert
		const hasAny = items.some(x => x.pid && x.pmid);
		if(!hasAny){
		  $('#dependency_alerts').html('');
		  return;
		}

		$.ajax({
		  type: 'POST',
		  url: "<?= site_url('salesform-api/check_product_dependencies') ?>",
		  dataType: 'json',
		  data: {
			lead_id: SALES.leadId,
			sid: (items[0] ? ($('input[name="sid"]').val() || '') : ''),
			items: items,
			'<?= csrf_token() ?>': '<?= csrf_hash() ?>'
		  },
		  success: function(resp){
			if(resp?.error !== 'No'){
			  $('#dependency_alerts').html('');
			  return;
			}

			const v = resp.violations || [];
			if(!v.length){
			  $('#dependency_alerts').html('');
			  return;
			}

			// highlight parent + offending child rows
			v.forEach(x => {
			  if(x.parent_row) $('.product_row[data-prow="'+x.parent_row+'"]').addClass('dep-offender');
			  (x.child_rows || []).forEach(r => $('.product_row[data-prow="'+r+'"]').addClass('dep-offender'));
			});

			var html =
			  '<div class="alert alert-warning py-2 mb-2">' +
				'<div class="fw-semibold mb-1">Dependency check failed</div>' +
				'<ul class="mb-0 ps-3">';

			for (var i = 0; i < v.length; i++) {
			  html += '<li>' + v[i].message + '</li>';
			}

			html +=
				'</ul>' +
			  '</div>';
			$('#dependency_alerts').html(html);
		  }
		});
	  };
	
	/* ═══════════════════════════════════════
	   FORM LOCKING — Concurrent edit prevention
	   ═══════════════════════════════════════ */
	var SF_TAB_TOKEN = Math.random().toString(36).substr(2, 12) + Date.now().toString(36);
	var sfLockInterval = null;
	var sfIsLocked = false;

	function sfLockInit(){
		if(!window.SF_LOCK_ENABLED) return;

		// Acquire lock on page load
		sfLockAcquire();

		// Heartbeat every 30 seconds
		sfLockInterval = setInterval(sfLockHeartbeat, 30000);

		// Release on page close
		window.addEventListener('beforeunload', function(){
			if(sfIsLocked) return; // we don't hold the lock
			var fd = new FormData();
			fd.append('lead_id', SALES.leadId);
			fd.append('tab_token', SF_TAB_TOKEN);
			fd.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
			navigator.sendBeacon(BASE_URL + '/salesform-api/lock-release', fd);
		});

		// Takeover button
		$('#sfLockTakeover').on('click', function(){
			var $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Taking over...');
			appAjax({
				url: BASE_URL + '/salesform-api/lock-takeover',
				data: { lead_id: SALES.leadId, tab_token: SF_TAB_TOKEN },
				onSuccess: function(resp){
					$btn.prop('disabled', false).html('<i class="fas fa-sign-in-alt me-1"></i>Take Over');
					if(resp.error === 'No'){
						sfUnlockUI();
					}
				}
			});
		});
	}

	function sfLockAcquire(){
		appAjax({
			url: BASE_URL + '/salesform-api/lock-acquire',
			data: { lead_id: SALES.leadId, tab_token: SF_TAB_TOKEN },
			showLoader: false,
			onSuccess: function(resp){
				if(resp.error !== 'No') return;
				if(resp.locked){
					sfLockUI(resp.locked_by, resp.locked_at);
				} else {
					sfUnlockUI();
				}
			}
		});
	}

	function sfLockHeartbeat(){
		if(!window.SF_LOCK_ENABLED) return;
		appAjax({
			url: BASE_URL + '/salesform-api/lock-heartbeat',
			data: { lead_id: SALES.leadId, tab_token: SF_TAB_TOKEN },
			showLoader: false,
			onSuccess: function(resp){
				if(resp.error !== 'No') return;

				if(resp.status === 'taken_over'){
					// Someone took over our lock
					sfLockUI(resp.taken_by, '');
					$.alert({
						title: '<i class="fas fa-exclamation-triangle text-warning me-2"></i>Session Taken Over',
						content: 'Your editing session was taken over by <strong>' + (resp.taken_by || 'another user') + '</strong>. The form is now read-only.',
						type: 'orange'
					});
				} else if(resp.status === 'ok' || resp.status === 'reacquired'){
					// We still hold the lock or reacquired — all good
					if(sfIsLocked) sfUnlockUI();
				}
			}
		});
	}

	function sfLockUI(lockedBy, lockedAt){
		sfIsLocked = true;
		var msg = 'This lead is being edited by <strong>' + (lockedBy || 'another user') + '</strong>';
		if(lockedAt) msg += ' (since ' + lockedAt + ')';
		msg += '. Form is read-only.';
		$('#sfLockMsg').html(msg);
		$('#sfLockBanner').slideDown(200);
		$('.sf-page').addClass('sf-form-locked');

		// Disable all form inputs in loaded sections
		$('.sf-section input, .sf-section select, .sf-section textarea').prop('disabled', true);
		$('.sf-section button').not('#sfLockTakeover').not('[data-bs-toggle="tab"]').prop('disabled', true);
	}

	function sfUnlockUI(){
		sfIsLocked = false;
		$('#sfLockBanner').slideUp(200);
		$('.sf-page').removeClass('sf-form-locked');

		// Re-enable inputs (respect section-level read-only)
		$('.sf-section[data-can-edit="1"] input, .sf-section[data-can-edit="1"] select, .sf-section[data-can-edit="1"] textarea').prop('disabled', false);
		$('.sf-section[data-can-edit="1"] button').prop('disabled', false);
		// Keep readonly sections disabled
		$('.sf-section[data-can-edit="0"] input, .sf-section[data-can-edit="0"] select, .sf-section[data-can-edit="0"] textarea').prop('disabled', true);
		$('.sf-section[data-can-edit="0"] button').not('[data-bs-toggle="tab"]').not('.system_product_log').not('.system_pricing_log').prop('disabled', true);
	}

	$(function(){

		if (SALES.sections.length) {
			const first = SALES.sections[0];
			SALES.loaded.add(first);
			loadSection(first);
		}
		setupLazyLoad();
		sfLockInit();
		
		if( $('#send_customer_consent').length ){
		
			$(document).on( 'click', '#send_customer_consent', function ( e ){
			
				e.preventDefault();
				
				var $post_url 			= $(this).attr('href');
				var $customer_email 	= $('[name="email"]').val();
				var $mobile_no 			= $('[name="mobile_no"]').val();
				
				var consent_email_box = $.confirm({
					title: 'Send customer consent',
					content: '<form id="send_consent_form">'+
						'<div class="form-group">'+
							'<div class="d-flex">'+
								'<div class="form-check mb-2 form-check-success me-2">'+
									'<input type="radio" name="send_over" value="Email" class="form-check-input">'+
									'<label class="form-check-label" for="send_over">Email</label>'+
								'</div>'+
								'<div class="form-check mb-2 form-check-success me-2">'+
									'<input type="radio" name="send_over" value="SMS" class="form-check-input">'+
									'<label class="form-check-label">SMS</label>'+
								'</div>'+
								'<div class="form-check mb-2 form-check-success me-2">'+
									'<input type="radio" name="send_over" value="Both" class="form-check-input">'+
									'<label class="form-check-label">Both</label>'+
								'</div>'+
							'</div>'+
						'</div>'+
						'<span class="text-danger" id="error_send_over"></span>'+
					'</form>',
					onOpen : function(){
						
						
						appAjax({
							form	: salesform,
							url		: "<?php echo base_url('consent-approved_by_customer');?>",
							data	: {
								'lead_id' : SALES.leadId
							},
							onSuccess: function (resp) {
								
								if( response.consent_provided == "Yes"){
									
									$.alert({
										title: false,
										content: "This customer has already provided his consent. Resending this will revoke the existing consent. Do you still want to continue? (Y/N)",
										buttons: {
											Process: {
												text: 'Yes',
												action: function () {
													
												}
											},
											Cancel: {
												text: 'No',
												action: function () {
													
													consent_email_box.close();
													
												}
											}
										}
									});
								}
							}
						});
					},
					buttons: {
						Proceed: {
							text : 'PROCEED',
							action : function(){
								
								var send_over = this.$content.find('#send_consent_form [name="send_over"]:checked').val();
								
								if( send_over === undefined ){
									$.alert('Please provide how you want to send');
									return false;
								}else {
									
									if( send_over == "Email" && $customer_email == ""){
										$.alert("Customer email id is missing");
										return false;
									}
									
									if( send_over == "SMS" && $mobile_no == ""){
										$.alert("Mobile No. is missing");
										return false;
									}
									
									if( send_over == "Both" && ( $customer_email == "" || $mobile_no == "") ){
										$.alert("Customer email or Mobile No. is missing");
										return false;
									}
									
									$.ajax({
										type	: "POST",
										url		: $post_url,    
										data	: {
											'send_over' : send_over
										},
										beforeSend	: function () {
											waitingDialog.show('Processing...');
										},
										complete	: function() {
											waitingDialog.hide();
										},
										dataType : 'json',
										success: function( response ) {
											
											waitingDialog.hide();
											consent_email_box.close();
											$.alert({
												title: false,
												content: response.message,
												autoClose: 'Cancel|1000',
												buttons: {
													Cancel: {
														text: 'Close',
														action: function () {
															consent_email_box.close();
														}
													}
												}
											});
										}
									});
								}
								return false;
							}
						},
						Cancel: {
							text: 'Cancel',
							action: function () {
							}
						}
					}
				});
			
			});
			
		}

		/* ── Send Document Request ── */
		$(document).on('click', '#send_document_request', function(e){
			e.preventDefault();
			$('#sfFabToggle').removeClass('open');
			$('#sfFabPanel').removeClass('show');

			var $email    = $('[name="email"]').val() || '';
			var $mobile   = $('[name="mobile_no"]').val() || '';

			$.confirm({
				title: '<i class="fas fa-file-upload me-2" style="color:#0891b2"></i>Send Document Request',
				columnClass: 'col-md-4 col-md-offset-4',
				content:
					'<p style="font-size:.84rem;color:#667085;margin-bottom:12px">Send the customer a link to upload their documents via the Customer Portal.</p>' +
					'<div class="d-flex flex-column gap-2">' +
						'<label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1.5px solid var(--bs-gray-200,#e5e7eb)">' +
							'<input type="radio" name="doc_send_over" value="Email" class="form-check-input"' + ($email ? ' checked' : '') + '>' +
							'<span style="font-size:.84rem"><i class="fas fa-envelope me-1" style="color:#3b82f6"></i>Email' + ($email ? ' <small class="text-muted">('+escHtml($email)+')</small>' : ' <small class="text-danger">(not available)</small>') + '</span>' +
						'</label>' +
						'<label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1.5px solid var(--bs-gray-200,#e5e7eb)">' +
							'<input type="radio" name="doc_send_over" value="SMS" class="form-check-input"' + (!$email && $mobile ? ' checked' : '') + '>' +
							'<span style="font-size:.84rem"><i class="fas fa-sms me-1" style="color:#10b981"></i>SMS' + ($mobile ? ' <small class="text-muted">('+escHtml($mobile)+')</small>' : ' <small class="text-danger">(not available)</small>') + '</span>' +
						'</label>' +
						'<label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1.5px solid var(--bs-gray-200,#e5e7eb)">' +
							'<input type="radio" name="doc_send_over" value="Both" class="form-check-input">' +
							'<span style="font-size:.84rem"><i class="fas fa-paper-plane me-1" style="color:#8b5cf6"></i>Both Email & SMS</span>' +
						'</label>' +
					'</div>' +
					'<div class="text-danger small mt-2" id="err_doc_send"></div>',
				buttons: {
					send: {
						text: '<i class="fas fa-paper-plane me-1"></i>Send',
						btnClass: 'btn-primary',
						action: function(){
							var sendOver = this.$content.find('[name="doc_send_over"]:checked').val();
							if(!sendOver){
								$('#err_doc_send').text('Please select a sending method.');
								return false;
							}
							if((sendOver === 'Email' || sendOver === 'Both') && !$email){
								$('#err_doc_send').text('Customer email is missing.');
								return false;
							}
							if((sendOver === 'SMS' || sendOver === 'Both') && !$mobile){
								$('#err_doc_send').text('Customer mobile is missing.');
								return false;
							}

							var $btn = this.$btnc.find('.btn-primary').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Sending...');
							var jc = this;

							appAjax({
								url: "<?= site_url('salesform-api/send_document_request') ?>",
								data: {
									lead_id: SALES.leadId,
									send_over: sendOver
								},
								onSuccess: function(resp){
									$btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i>Send');
									if(resp.error === 'No'){
										jc.close();
										if(typeof show_success_alert === 'function') show_success_alert('Sent', resp.message);
										// Refresh remarks section
										SALES.cache['remarks_for_all'] = null;
										SALES.loaded.delete('remarks_for_all');
										loadSection('remarks_for_all');
									} else {
										$('#err_doc_send').text(resp.message);
									}
								},
								onError: function(){
									$btn.prop('disabled', false).html('<i class="fas fa-paper-plane me-1"></i>Send');
								}
							});
							return false;
						}
					},
					cancel: { text: 'Cancel' }
				}
			});
		});

		/* ── Rebate Update SMS ── */
		$(document).on('click', '#send_rebate_update_sms', function(e){
			e.preventDefault(); e.stopPropagation();
			$.confirm({
				title: 'Send Rebate Upload SMS',
				content: 'Send an SMS to the sales rep notifying that the quote has been uploaded to SolarVIC portal?',
				type: 'blue',
				buttons: {
					send: { text: '<i class="fas fa-sms me-1"></i>Send', btnClass: 'btn-primary', action: function(){
						appAjax({
							url: "<?= site_url('salesform-api/send_rebate_update_sms') ?>",
							data: { lead_id: SALES.leadId },
							onSuccess: function(resp){
								if(resp.error === 'No'){
									if(typeof show_success_alert === 'function') show_success_alert('Sent', resp.message);
								} else {
									if(typeof show_error_alert === 'function') show_error_alert('Error', resp.message);
								}
							}
						});
					}},
					cancel: function(){}
				}
			});
		});

		/* ── Rebate Status Update SMS ── */
		$(document).on('click', '#send_rebate_status_sms', function(e){
			e.preventDefault(); e.stopPropagation();
			$.confirm({
				title: 'Send Status Update SMS',
				content: 'Send an SMS to the sales rep notifying the SolarVIC status change?',
				type: 'blue',
				buttons: {
					send: { text: '<i class="fas fa-sms me-1"></i>Send', btnClass: 'btn-primary', action: function(){
						appAjax({
							url: "<?= site_url('salesform-api/send_rebate_status_sms') ?>",
							data: { lead_id: SALES.leadId },
							onSuccess: function(resp){
								if(resp.error === 'No'){
									if(typeof show_success_alert === 'function') show_success_alert('Sent', resp.message);
								} else {
									if(typeof show_error_alert === 'function') show_error_alert('Error', resp.message);
								}
							}
						});
					}},
					cancel: function(){}
				}
			});
		});

		/* ── Revoke Approval ── */
	$(document).on('click', '#revoke_approval_btn', function(e){
		e.preventDefault();
		$('#sfFabToggle').removeClass('open');
		$('#sfFabPanel').removeClass('show');

		$.confirm({
			title: '<i class="fas fa-undo text-danger me-2"></i>Revoke Quotation Approval',
			columnClass: 'col-md-5 col-md-offset-3',
			type: 'red',
			content:
				'<div class="alert alert-warning py-2 mb-3" style="font-size:.8rem">' +
					'<i class="fas fa-exclamation-triangle me-1"></i>' +
					'This will reset the quotation to unapproved status. The lead will be reopened and the customer signature will be cleared.' +
				'</div>' +
				'<div class="mb-2">' +
					'<label class="form-label small fw-semibold">Reason <span class="text-danger">*</span></label>' +
					'<textarea class="form-control form-control-sm rv-reason" rows="3" placeholder="Why is this approval being revoked?"></textarea>' +
					'<div class="text-danger small mt-1" id="err_revoke_reason"></div>' +
				'</div>',
			buttons: {
				revoke: {
					text: '<i class="fas fa-undo me-1"></i>Revoke Approval',
					btnClass: 'btn-danger',
					action: function(){
						var jc = this;
						var reason = jc.$content.find('.rv-reason').val().trim();

						if(!reason){
							$('#err_revoke_reason').text('Reason is required.');
							return false;
						}

						jc.buttons.revoke.disable();
						jc.buttons.revoke.setText('<i class="fas fa-spinner fa-spin me-1"></i>Revoking...');

						appAjax({
							url: "<?= site_url('salesform-api/revoke_approval') ?>",
							data: { lead_id: SALES.leadId, reason: reason },
							onSuccess: function(resp){
								if(resp.error === 'No'){
									show_success_alert(resp.message || 'Approval revoked.');
									jc.close();
									location.reload();
								} else {
									show_error_alert(resp.message || 'Failed to revoke.');
									jc.buttons.revoke.enable();
									jc.buttons.revoke.setText('<i class="fas fa-undo me-1"></i>Revoke Approval');
								}
							},
							onError: function(){
								show_error_alert('Request failed.');
								jc.buttons.revoke.enable();
								jc.buttons.revoke.setText('<i class="fas fa-undo me-1"></i>Revoke Approval');
							}
						});

						return false;
					}
				},
				cancel: { text: 'Cancel' }
			}
		});
	});

		/* ── Approve Manually ── */
	$(document).on('click', '#approve_manually_btn', function(e){
		e.preventDefault();
		// Close FAB panel
		$('#sfFabToggle').removeClass('open');
		$('#sfFabPanel').removeClass('show');

		// First fetch systems for the lead
		appAjax({
			url: "<?= site_url('salesform-api/approve_manually_systems') ?>",
			data: { lead_id: SALES.leadId },
			onSuccess: function(resp){
				if(resp.error !== 'No') return;

				var systems = resp.systems || [];
				var sysCount = resp.count || 0;

				// Build system selector HTML (only if multiple systems)
				var sysHtml = '';
				if(sysCount > 1){
					sysHtml = '<div class="mb-3"><label class="form-label small fw-semibold">Select System <span class="text-danger">*</span></label>';
					sysHtml += '<div class="d-flex flex-column gap-2">';
					systems.forEach(function(s){
						sysHtml += '<label class="d-flex align-items-start gap-2 p-2 rounded-3" style="cursor:pointer;border:1.5px solid var(--bs-gray-200);transition:all .15s"' +
							' onmouseover="this.style.borderColor=\'var(--bs-primary)\'" onmouseout="if(!this.querySelector(\'input\').checked)this.style.borderColor=\'var(--bs-gray-200)\'">' +
							'<input type="radio" name="selected_system" value="'+s.sid+'" class="form-check-input mt-1" style="flex-shrink:0">' +
							'<div><div class="fw-semibold" style="font-size:.84rem">System '+s.sid+'</div>' +
							'<div class="text-muted" style="font-size:.74rem">'+escHtml(s.summary || 'No products')+'</div></div></label>';
					});
					sysHtml += '</div><div class="text-danger small mt-1" id="err_selected_system"></div></div>';
				}

				var approveBox = $.confirm({
					title: '<i class="fas fa-check-circle text-success me-2"></i>Approve Manually',
					columnClass: 'col-md-5 col-md-offset-3',
					content:
						sysHtml +
						'<div class="mb-3">' +
							'<label class="form-label small fw-semibold">Sale Date <span class="text-danger">*</span></label>' +
							'<input type="text" class="form-control form-control-sm am-sale-date" placeholder="Select date" autocomplete="off">' +
							'<div class="text-danger small mt-1" id="err_sale_date"></div>' +
						'</div>' +
						'<div class="mb-2">' +
							'<label class="form-label small fw-semibold">Remarks</label>' +
							'<textarea class="form-control form-control-sm am-remarks" rows="3" placeholder="Reason for manual approval (optional)"></textarea>' +
						'</div>',
					onContentReady: function(){
						this.$content.find('.am-sale-date').flatpickr({
							dateFormat: 'Y-m-d',
							allowInput: true,
							maxDate: 'today',
							defaultDate: new Date(),
							onOpen: function(sel,str,inst){
								inst.calendarContainer.classList.add('fp-top-most');
							}
						});
						// Highlight selected system card
						this.$content.find('[name="selected_system"]').on('change', function(){
							var $labels = $(this).closest('.d-flex').find('label');
							$labels.css('borderColor','var(--bs-gray-200)');
							$(this).closest('label').css('borderColor','var(--bs-primary)');
							$('#err_selected_system').text('');
						});
					},
					buttons: {
						approve: {
							text: '<i class="fas fa-check me-1"></i>Approve',
							btnClass: 'btn-success',
							action: function(){
								var jc = this;
								var saleDate = jc.$content.find('.am-sale-date').val().trim();
								var remarks  = jc.$content.find('.am-remarks').val().trim();
								var selSys   = 0;

								// Validate
								$('#err_sale_date').text('');
								$('#err_selected_system').text('');

								if(!saleDate){
									$('#err_sale_date').text('Sale date is required.');
									return false;
								}

								if(sysCount > 1){
									selSys = parseInt(jc.$content.find('[name="selected_system"]:checked').val()) || 0;
									if(!selSys){
										$('#err_selected_system').text('Please select a system.');
										return false;
									}
								}

								var $btn = jc.$btnc.find('.btn-success').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Approving...');

								appAjax({
									url: "<?= site_url('salesform-api/approve_manually') ?>",
									data: {
										lead_id: SALES.leadId,
										sale_date: saleDate,
										remarks: remarks,
										selected_system: selSys
									},
									onSuccess: function(resp){
										$btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Approve');
										if(resp.error === 'No'){
											approveBox.close();
											if(typeof show_success_alert === 'function') show_success_alert('Approved', resp.message);

											// Refresh affected sections
											['system_specification','installation_detail','payment_detail'].forEach(function(sec){
												SALES.cache[sec] = null;
												SALES.loaded.delete(sec);
												loadSection(sec);
											});

											// Refresh salesform summary bar (quotation status badge)
											$('.sf-status-badge').removeClass('sf-st-draft sf-st-sent sf-st-viewed sf-st-expired')
												.addClass('sf-st-approved')
												.html('<i class="fas fa-check-circle"></i> Approved <span class="sf-st-date">'+saleDate+'</span>');

											// Hide the approve button from FAB
											$('#approve_manually_btn').closest('.sf-fab-item').fadeOut(300);
										} else {
											$.alert({title: 'Error', content: resp.message, type: 'red'});
										}
									},
									onError: function(){
										$btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Approve');
									}
								});
								return false; // keep dialog open
							}
						},
						cancel: {
							text: 'Cancel'
						}
					}
				});
			}
		});
	});

	$(document).on('click', '#payment_detail .delete_payment', function( e ){
			
			e.preventDefault();
			let id 	= $(this).closest('[data-id]').attr('data-id');
			
			$.confirm({
				icon: 'fa fa-trash',
				theme: 'modern',
				closeIcon: true,
				animation: 'scale',
				type: 'blue',
				title: 'Are you sure you want to delete this payment data ?',
				content: '',
				buttons: {
					formSubmit: {
						text: 'Yes',
						btnClass: 'btn-blue',
						action: function () {
							
							appAjax({
								url: "<?php echo site_url('salesform-api/delete_payment_data');?>",
								data: {
									'lead_id' 	: SALES.leadId,
									'id' 		: id,
								},
								onSuccess: function (resp) {
									
									if (resp.error === 'No') {
										SALES.cache['payment_detail'] = null;
										SALES.loaded.delete('payment_detail');
										loadSection('payment_detail');
									} else {
										showAjaxError('Error', resp.message || 'Unable to update payment detail.');
									}
								}
							});	
						
						}
					},
					cancel: function () {
						//close
					},
				}
			});
		});
	});

	function setupLazyLoad(){
		const els = document.querySelectorAll('.sale-section');

		const io = new IntersectionObserver((entries) => {
			entries.forEach(entry => {
				if (!entry.isIntersecting) return;

				const sectionKey = entry.target.dataset.section;
				if (SALES.loaded.has(sectionKey)) return;

				loadSection(sectionKey);
				SALES.loaded.add(sectionKey);
			});
		}, { threshold: 0.15 });
		els.forEach(el => io.observe(el));
	}
	
	function loadSection(sectionKey){

	  const $wrap = $('#sec_' + sectionKey);

	  if (!SALES.perm[sectionKey] || SALES.perm[sectionKey].view !== true) {
		return $.Deferred().resolve().promise();
	  }

	  // ✅ NEW: prevent duplicate loads while a request is already running
	  if (SALES.xhr[sectionKey]) {
		return SALES.xhr[sectionKey];   // return existing promise instead of aborting
	  }

	  // cache
	  if (SALES.cache[sectionKey]) {
		$wrap.html(SALES.cache[sectionKey]);
		return $.Deferred().resolve().promise();
	  }

	  $wrap.html('<div class="card"><div class="card-body text-muted">Loading ' + pretty(sectionKey) + '...</div></div>');

	  SALES.xhr[sectionKey] = $.ajax({
		url: BASE_URL + '/salesform/section/' + SALES.leadId + '/' + sectionKey,
		method: 'GET',
		cache: false,
		data: { _ts: Date.now() }
	  }).done(function(html){

		SALES.cache[sectionKey] = html;
		$wrap.html(html);

		const $sec = $wrap.find('.sf-section[data-can-edit="0"]');
		if ($sec.length) {
		  // Disable all form inputs
		  $sec.find('input,select,textarea').prop('disabled', true);
		  // Disable all action buttons except tab toggles and log/history buttons
		  $sec.find('button').not('[data-bs-toggle="tab"]').not('.system_product_log').not('.system_pricing_log').prop('disabled', true);
		  // Keep links clickable for navigation
		  $sec.find('a').css('pointer-events', 'auto');
		}

		AppUI.initTooltips();
		initFlatpickr();
		initSelect2();
		if(sectionKey === "customer_detail"){
		  alternate_contact_detail();
		}

		// If form is locked, disable newly loaded section
		if(sfIsLocked){
		  $wrap.find('input,select,textarea').prop('disabled', true);
		  $wrap.find('button').not('#sfLockTakeover').not('[data-bs-toggle="tab"]').prop('disabled', true);
		}

	  }).fail(function(xhr){
		if (xhr.statusText === 'abort') return;

		$wrap.html(
		  '<div class="alert alert-danger mb-3">' +
		  'Failed to load ' + pretty(sectionKey) + '. (HTTP ' + xhr.status + ')' +
		  '<button type="button" class="btn btn-sm btn-outline-danger ms-2" data-sf-retry="' + sectionKey + '">Retry</button>' +
		  '</div>'
		);
	  }).always(function(){
		SALES.xhr[sectionKey] = null;
	  });

	  return SALES.xhr[sectionKey];
	}

	$(document).on('click', '[data-sf-retry]', function(){
		const key = $(this).data('sf-retry');
		SALES.cache[key] = null;
		SALES.loaded.delete(key);
		loadSection(key);
	});

	function pretty(s){
		return String(s).replaceAll('_',' ');
	}
	
	$(document).on('click', '.js-copy-name', function () {
		const name = [
			$('[name="title"] option:selected').text(),
			$('[name="first_name"]').val(),
			$('[name="last_name"]').val()
		].join(' ').replace(/\s+/g, ' ').trim();

		if (!name) return toast('Nothing to copy');

		navigator.clipboard.writeText(name);
		flashBtn(this, 'Copied');
	});
	
	$(document).on('click', '.js-copy-address', function () {
		const address = [
			$('[name="address"]').val(),
			$('[name="suburb"]').val(),
			$('[name="state"] option:selected').text(),
			$('[name="postcode"]').val()
		].filter(Boolean).join(', ');

		if (!address) return toast('Nothing to copy');

		navigator.clipboard.writeText(address);
		flashBtn(this, 'Copied');
	});
	
	function flashBtn(el){
		const $icon = $(el).find('i');

		$icon
		.removeClass('fa-copy text-primary')
		.addClass('fa-check text-success');

		setTimeout(() => {
		$icon
		  .removeClass('fa-check text-success')
		  .addClass('fa-copy text-primary');
		}, 1200);
	}
	
	// Field name → section mapping (used to show errors on correct tabs)
	var fieldSectionMap = {
		// customer_detail
		title:'customer_detail', first_name:'customer_detail', last_name:'customer_detail',
		phone_no:'customer_detail', mobile_no:'customer_detail', email:'customer_detail',
		address:'customer_detail', suburb:'customer_detail', state:'customer_detail', postcode:'customer_detail',
		name_to_printed:'customer_detail', copy_address:'customer_detail',
		install_address:'customer_detail', install_suburb:'customer_detail', install_state:'customer_detail', install_postcode:'customer_detail',
		system_type:'customer_detail', business_name:'customer_detail', trading_as:'customer_detail', abn:'customer_detail', business_type:'customer_detail',
		is_existing_system:'customer_detail', existing_system_size:'customer_detail', existing_no_panels:'customer_detail',
		existing_inverter_size:'customer_detail', existing_battery_size:'customer_detail', old_system_action:'customer_detail',
		rebate_applied:'customer_detail', solar_rebate:'customer_detail',
		// electricity_detail
		nmi_no:'electricity_detail', meter_no:'electricity_detail', meter_phase:'electricity_detail',
		ele_retailer:'electricity_detail', ele_distributor:'electricity_detail',
		// pre_approval
		pre_approval_applied:'pre_approval', pre_approval_no:'pre_approval',
		pre_approval_apply_date:'pre_approval', pre_approval_expiry_date:'pre_approval', pre_approval_applied_by:'pre_approval',
	};

	function clearValidationMarkers(){
		$('.sf-nav-pill').removeClass('sf-has-error');
		$('.sf-nav-pill .sf-err-badge').remove();
		$('#sfValidationSummary').remove();
	}

	function markSectionErrors(errors){
		if(!errors || typeof errors !== 'object') return;

		var errorMap = {};  // sectionKey => { count, fields[] }
		var $page = $('.sf-page');
		var isTab = $page.hasClass('sf-tab-mode') || $page.hasClass('sf-auto-tab');

		// 1. Map error field names to sections
		$.each(errors, function(field, msg){
			var section = fieldSectionMap[field] || null;

			// If not in static map, try to find in DOM
			if(!section){
				var $el = salesform.find('[name="'+field+'"], [name="'+field+'[]"]').first();
				if($el.length){
					var $sec = $el.closest('.sale-section');
					if($sec.length) section = $sec.data('section');
				}
			}

			// Dynamic fields (installation_detail) — fallback
			if(!section) section = 'installation_detail';

			if(!errorMap[section]) errorMap[section] = { count:0, fields:[] };
			errorMap[section].count++;
			errorMap[section].fields.push(msg);
		});

		// 2. Badge nav pills
		$.each(errorMap, function(key, data){
			var $pill = $('.sf-nav-pill[data-section-scroll="'+key+'"]');
			if($pill.length){
				$pill.addClass('sf-has-error');
				$pill.find('.sf-err-badge').remove();
				$pill.append('<span class="sf-err-badge">'+data.count+'</span>');
			}
		});

		// 3. Build clickable error summary
		var keys = Object.keys(errorMap);
		if(keys.length){
			var totalErrors = 0;
			keys.forEach(function(k){ totalErrors += errorMap[k].count; });

			var html = '<div id="sfValidationSummary" class="sf-val-summary">';
			html += '<div class="sf-val-summary-head"><i class="fas fa-exclamation-triangle me-1"></i>' + totalErrors + ' missing field' + (totalErrors>1?'s':'') + ' in ' + keys.length + ' section' + (keys.length>1?'s':'') + '</div>';
			html += '<div class="sf-val-summary-list">';
			keys.forEach(function(key){
				var $pill = $('.sf-nav-pill[data-section-scroll="'+key+'"]');
				var label = $pill.find('span').text() || key.replace(/_/g,' ');
				html += '<button type="button" class="sf-val-summary-item" data-goto-section="'+key+'">';
				html += '<span class="sf-val-item-name">'+label+'</span>';
				html += '<span class="sf-val-item-count">'+errorMap[key].count+'</span>';
				html += '</button>';
			});
			html += '</div></div>';
			$('#sfValidationSummary').remove();
			$('.sf-sections-wrap').before(html);

			$('html,body').animate({scrollTop: $('#sfValidationSummary').offset().top - 80}, 300);
		}

		// 4. In tab mode: auto-select first error section and load it if needed
		if(isTab && keys.length){
			var firstKey = keys[0];
			var $firstSec = $('#sec_'+firstKey);

			if(!$firstSec.hasClass('sf-tab-selected')){
				$firstSec.addClass('sf-tab-selected');
				$('.sf-nav-pill[data-section-scroll="'+firstKey+'"]').addClass('selected');
			}

			// Ensure section is loaded, then scroll to first error
			if(!SALES.loaded.has(firstKey)){
				SALES.loaded.add(firstKey);
				loadSection(firstKey).then(function(){
					showFormErrors(salesform, errors);
					scrollToFirstError(firstKey);
				});
			} else {
				scrollToFirstError(firstKey);
			}
		}
	}

	function scrollToFirstError(sectionKey){
		var $sec = $('#sec_'+sectionKey);
		var $err = $sec.find('.is-invalid').first();
		if($err.length){
			setTimeout(function(){
				$('html,body').animate({scrollTop: $err.offset().top - 120}, 300);
				$err.focus();
			}, 150);
		} else {
			$('html,body').animate({scrollTop: $sec.offset().top - 80}, 300);
		}
	}

	// Click on summary item → load section if needed, navigate to it
	$(document).on('click', '[data-goto-section]', function(){
		var key = $(this).data('goto-section');
		var $page = $('.sf-page');
		var isTab = $page.hasClass('sf-tab-mode') || $page.hasClass('sf-auto-tab');

		if(isTab){
			$('#sec_'+key).addClass('sf-tab-selected');
			$('.sf-nav-pill[data-section-scroll="'+key+'"]').addClass('selected');
		}

		// Load if not loaded, then scroll
		if(!SALES.loaded.has(key)){
			SALES.loaded.add(key);
			loadSection(key).then(function(){
				// Re-apply error marks to newly loaded fields
				showFormErrors(salesform, window._lastValidationErrors || {});
				scrollToFirstError(key);
			});
		} else {
			scrollToFirstError(key);
		}
	});

	function salesform_submit( postdata, alert="Yes" ){

		clearValidationMarkers();
		window._lastValidationErrors = null;

		appAjax({
			form	: salesform,
			url		: salesform.attr('action'),
			data	: postdata,
			onSuccess: function (resp) {
				if (resp && resp.errors) {
				  window._lastValidationErrors = resp.errors;
				  showFormErrors(salesform, resp.errors);
				  markSectionErrors(resp.errors);
				  return;
				}

				if (resp && (resp.error === 'No' || resp.ok === true)) {
				  show_success_alert(resp.message);
				  return;
				}

				showAjaxError('Error', (resp && (resp.message || resp.msg)) || 'Something went wrong.');
			}
		});
	}
	
	$(document).on('click', '#save_form', function(e){
		
		e.preventDefault();
		salesform_submit( salesform.serialize()+"&action=SaveForm&validate_form=0" );
	});
	
	$(document).on('click', '#validate_submit_form', function(e){
		
		e.preventDefault();
		salesform_submit( salesform.serialize()+"&action=ValidateSaveForm&validate_form=1" );	
	});
	
	$(document).on('click', '.expire_consent', function ( e ){
		
		e.preventDefault();
		
		var action_url = $(this).attr('href');
				
		$.confirm({
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Are you sure you want to mark this as expired ?',
			content: '',
			buttons: {
				formSubmit: {
					text: 'Yes',
					btnClass: 'btn-blue',
					action: function () {
						
						appAjax({
							url: action_url,
							method	: 'GET',
							onSuccess: function (resp) {
								
								if (resp.error === 'No') {
									SALES.cache['consent'] = null;
									SALES.loaded.delete('consent');
									loadSection('consent');
								} else {
									showAjaxError('Error', resp.message || 'Unable to update status.');
								}
							}
						});	
					}
				},
				cancel: function () {
					//close
				},
			}
		});	
	});
	
	$(document).on('click', '#create_consent', function ( e ){

		// Load consent form options via AJAX then show dialog
		$.ajax({
			url: "<?= site_url('salesform-api/consent_form') ?>",
			type: 'POST',
			data: { lead_id: SALES.leadId },
			success: function(html) {
				// Parse the form HTML to extract options
				var $tmp = $('<div>').html(html);
				var formOpts = '';
				$tmp.find('select[name="consent_form_id"] option').each(function(){
					formOpts += '<option value="' + $(this).val() + '">' + $(this).text() + '</option>';
				});

				$.confirm({
					title: '<i class="fas fa-file-signature me-2"></i>Create Consent',
					columnClass: 'col-md-5 col-lg-4',
					type: 'blue',
					content: '' +
						'<div class="mb-3">' +
							'<label class="form-label fw-semibold" style="font-size:.84rem">Consent Type <span class="text-danger">*</span></label>' +
							'<select id="jcConsentForm" class="form-select form-select-sm">' + formOpts + '</select>' +
						'</div>' +
						'<div class="mb-2">' +
							'<label class="form-label fw-semibold" style="font-size:.84rem">Send Via <span class="text-danger">*</span></label>' +
							'<div class="d-flex gap-3">' +
								'<label class="d-flex align-items-center gap-2 cursor-pointer"><input type="radio" name="jc_send_over" value="email" class="form-check-input" checked><span style="font-size:.82rem"><i class="fas fa-envelope me-1 text-primary"></i>Email</span></label>' +
								'<label class="d-flex align-items-center gap-2 cursor-pointer"><input type="radio" name="jc_send_over" value="sms" class="form-check-input"><span style="font-size:.82rem"><i class="fas fa-sms me-1 text-success"></i>SMS</span></label>' +
								'<label class="d-flex align-items-center gap-2 cursor-pointer"><input type="radio" name="jc_send_over" value="both" class="form-check-input"><span style="font-size:.82rem"><i class="fas fa-paper-plane me-1 text-info"></i>Both</span></label>' +
							'</div>' +
						'</div>',
					buttons: {
						send: {
							text: '<i class="fas fa-paper-plane me-1"></i>Create & Send',
							btnClass: 'btn-primary',
							action: function(){
								var box = this;
								var $c = box.$content;
								var formId = $c.find('#jcConsentForm').val();
								var sendOver = $c.find('[name="jc_send_over"]:checked').val();

								if (!formId) {
									$.alert('Please select a consent type.');
									return false;
								}

								box.buttons.send.disable();
								box.buttons.send.setText('<i class="fas fa-spinner fa-spin me-1"></i>Sending...');

								$.ajax({
									url: "<?= site_url('salesform-api/consent_form_post') ?>",
									type: 'POST',
									data: {
										consent_form_id: formId,
										lead_id: SALES.leadId,
										module: 'leads',
										send_over: sendOver
									},
									dataType: 'json',
									success: function(resp) {
										if (resp.error === 'No') {
											show_success_alert(resp.message || 'Consent created and sent.');
											box.close();
											SALES.cache['consent'] = null;
											SALES.loaded.delete('consent');
											loadSection('consent');
										} else {
											show_error_alert(resp.message || 'Failed to create consent.');
											box.buttons.send.enable();
											box.buttons.send.setText('<i class="fas fa-paper-plane me-1"></i>Create & Send');
										}
									},
									error: function() {
										show_error_alert('Request failed.');
										box.buttons.send.enable();
										box.buttons.send.setText('<i class="fas fa-paper-plane me-1"></i>Create & Send');
									}
								});

								return false;
							}
						},
						cancel: { text: 'Cancel' }
					}
				});
			}
		});
	});
	
	add_new_system = function( element ){
		
		$.confirm({
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Are you sure you want to add a new system ?',
			content: '',
			buttons: {
				formSubmit: {
					text: 'Yes',
					btnClass: 'btn-blue',
					action: function () {
						
						appAjax({
							url: "<?php echo site_url('salesform-api/create_new_system');?>",
							data: {
								'lead_id' 	: SALES.leadId,
							},
							onSuccess: function (resp) {
								
								if (resp.error === 'No') {
									SALES.cache['system_specification'] = null;
									SALES.loaded.delete('system_specification');
									loadSection('system_specification');
								} else {
									showAjaxError('Error', resp.message || 'Unable to update status.');
								}
							}
						});	
					}
				},
				cancel: function () {
					//close
				},
			}
		});	
	}
	
	$(document).on('click', '#add_new_system', function( e ){
		
		e.preventDefault();
		
		appAjax({
			form	: salesform,
			url		: salesform.attr('action'),
			data 	: salesform.serialize()+"&action=SaveForm&validate_form=0",
			onSuccess: function(resp, $form) {
				add_new_system( $(this) );
			}
		});
		
	});
	
	$(document).on('click', '.system_product_action', function(e){

		e.preventDefault();

		var sid = $(this).attr('data-sid');
		var $container = $('#sys_' + sid + '_product_form');

		// Toggle: if already open, close it
		if ($container.hasClass('show')) {
			$container.removeClass('show').hide().empty();
			return;
		}

		// Close any other open product forms and edit rows
		$('.ss-pfi.show').not($container).removeClass('show').hide().empty();
		$('.ss-pr-editing').each(function(){ var o=$(this).data('origHtml'); if(o)$(this).html(o); $(this).removeClass('ss-pr-editing'); });

		// Set success callback before loading
		window._pfiOnSuccess = function(){
			SALES.cache['system_specification'] = null;
			SALES.loaded.delete('system_specification');
			loadSection('system_specification');
			SALES.loaded.add('system_specification');

			SALES.cache['installation_detail'] = null;
			SALES.loaded.delete('installation_detail');
			loadSection('installation_detail');
			SALES.loaded.add('installation_detail');

			setTimeout(function(){ SALES.checkProductDependencies(); }, 600);
		};

		// Load inline product form
		$container.html('<div class="text-muted small p-3 text-center"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</div>');
		$container.addClass('show').show();

		$.ajax({
			type: 'POST',
			url: "<?= site_url('salesform-api/product_form_inline') ?>",
			data: { lead_id: SALES.leadId, sid: sid, _ts: Date.now() }
		}).done(function(html){
			$container.html(html);
		}).fail(function(){
			$container.html('<div class="alert alert-danger small mb-0">Failed to load form.</div>');
		});
	});
	
	$(document).on('click', '.delete_system_action', function( e ){
			
		e.preventDefault();
		var $this 	= $(this);
		$sid 		= $(this).attr('data-sid');
		
		$.confirm({
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Are you sure you want to delete this system ?',
			content: '',
			buttons: {
				formSubmit: {
					text: 'Yes',
					btnClass: 'btn-blue',
					action: function () {
						
						appAjax({
							url		: "<?= site_url('salesform-api/delete_system') ?>",
							data	: {
								'lead_id' 	: SALES.leadId,
								'sid'		: $sid
							},
							onSuccess: function (resp) {
								
								if (resp.error === 'No') {
									SALES.cache['system_specification'] = null;
									SALES.loaded.delete('system_specification');
									loadSection('system_specification');
									SALES.cache['installation_detail'] = null;
									SALES.loaded.delete('installation_detail');
									loadSection('installation_detail');
								} else {
									showAjaxError('Error', resp.message || 'Unable to update status.');
								}
							}
						});	
							
					}
				},
				cancel: function () {
					//close
				},
			}
		});
		
	});
	
	$(document).on('click', '.system_product_log', function( e ){
			
		e.preventDefault();
		$sid = $(this).attr('data-sid');
		safeOffcanvas({
			title		: 'System product log',
			url			: "<?= site_url('salesform-api/system_product_log') ?>",
			method		: 'POST',
			postData 	: {
				'lead_id' 	: SALES.leadId,
				'sid'		: $sid
			},
			size	: '75%',
		});
	});
	
	system_pricing_detail = function( sid, selected_tab){
		
		appAjax({
			url		: "<?= site_url('salesform-api/system_pricing_detail') ?>",
			data	: {
				'lead_id' 	: SALES.leadId,
				'sid'		: sid
			},
			dataType : 'html',
			onSuccess: function ( response ) {
				AppUI.initTooltips();
				$('#'+selected_tab+"_detail").html( response);
			}
		});
		
	}
	
	$(document).on('click', '.update_pricing', function( e ){

		e.preventDefault();

		var $sid = $(this).attr('data-sid');
		var $editContainer = $('#sys_' + $sid + '_pricing_edit');
		var $detailContainer = $('#sys_' + $sid + '_pricing_detail');

		// Toggle: if already open, close it
		if ($editContainer.hasClass('show')) {
			$editContainer.removeClass('show').hide().empty();
			$detailContainer.show();
			return;
		}

		// Close other open pricing forms
		$('.ss-ppe.show').not($editContainer).each(function(){
			$(this).removeClass('show').hide().empty();
			var otherSid = $(this).data('sid');
			$('#sys_' + otherSid + '_pricing_detail').show();
		});

		// Set success callback
		window._ppeOnSuccess = function(sid){
			system_pricing_detail(sid, "sys_" + sid + "_pricing");
		};

		// Save main form first, then load inline pricing form
		appAjax({
			form	: salesform,
			url		: salesform.attr('action'),
			data 	: salesform.serialize()+"&action=SaveForm&validate_form=0",
			onSuccess: function(resp) {
				$detailContainer.hide();

				$editContainer.html('<div class="text-muted small p-3 text-center"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</div>');
				$editContainer.addClass('show').show();

				$.ajax({
					type: 'POST',
					url: "<?= site_url('salesform-api/pricing_form_inline') ?>",
					data: { lead_id: SALES.leadId, sid: $sid, _ts: Date.now() }
				}).done(function(html){
					$editContainer.html(html);
				}).fail(function(){
					$editContainer.html('<div class="alert alert-danger small mb-0">Failed to load pricing form.</div>');
					$detailContainer.show();
				});
			}
		});
	});

	// Clone system
	$(document).on('click', '.clone_system_action', function( e ){
		e.preventDefault();
		var $sid = $(this).attr('data-sid');

		$.confirm({
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Clone System #' + $sid + '?',
			content: 'This will create a new system with all products copied from System #' + $sid + '.',
			buttons: {
				formSubmit: {
					text: 'Yes, Clone',
					btnClass: 'btn-blue',
					action: function () {
						appAjax({
							url: "<?= site_url('salesform-api/clone_system') ?>",
							data: {
								'lead_id' : SALES.leadId,
								'sid'     : $sid
							},
							onSuccess: function (resp) {
								if (resp.error === 'No') {
									SALES.cache['system_specification'] = null;
									SALES.loaded.delete('system_specification');
									loadSection('system_specification');
								} else {
									showAjaxError('Error', resp.message || 'Unable to clone system.');
								}
							}
						});
					}
				},
				cancel: function () {}
			}
		});
	});
	
	// After sale cost — now handled inline in payment_detail.php
	
	$(document).on('click', '.system_pricing_log', function( e ){
			
		e.preventDefault();
		$sid = $(this).attr('data-sid');
		safeOffcanvas({
			title		: 'System product log',
			url			: "<?= site_url('salesform-api/system_pricing_log') ?>",
			method		: 'POST',
			postData 	: {
				'lead_id' 	: SALES.leadId,
				'sid'		: $sid
			},
			size	: '75%',
		});
	});
	
	alternate_contact_detail = function(){
	
		$.ajax({
			type	: "POST",
			url		: "<?php echo base_url('alternate_contact/contact_list');?>",    
			data	: {
				'lead_id' : SALES.leadId,
			},
			success: function(response) {
				
				$('#alternate_contact_detail').html(response);
				
			},
			error: function (response) {
				show_error_alert('Something went wrong.');
			}
		});
	}
	alternate_contact_detail();
		
	$(document).on('click', '.alternate_contact', function (e) {
		
		e.preventDefault();

		const action = $(this).data('action') || 'Add';
		const id     = $(this).data('id') || '';

		safeOffcanvas({
			title: 'Alternate contact',
			url: "<?= site_url('alternate_contact/alternate_contact_form') ?>",
			method: 'POST',
			postData: {
			  action	: action,
			  lead_id	: SALES.leadId,
			  id		: id
			},
			size: '75%',
			onSuccess: function(){
				alternate_contact_detail();
			}
		});
	});
	
	// Payment action — now handled inline in payment_detail.php
	
	$(document).on('click', '#create_opensolar_project', function (e) {

		e.preventDefault();

		$.confirm({
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Are you sure you want to create opensolar project?',
			content: '',
			buttons: {
				formSubmit: {
					text: 'Yes',
					btnClass: 'btn-blue',
					action: function () {

						appAjax({
							url		: "<?= site_url('opensolar-api/push') ?>",
							data	: {
								'lead_id' 	: SALES.leadId,
							},
							onSuccess: function (resp) {

							}
						});

					}
				},
				cancel: function () {
					//close
				},
			}
		});
	});

	$(document).on('click', '#create_pylon_job', function (e) {

		e.preventDefault();

		$.confirm({
			closeIcon: true,
			animation: 'scale',
			type: 'blue',
			title: 'Are you sure you want to create a Pylon job?',
			content: '',
			buttons: {
				formSubmit: {
					text: 'Yes',
					btnClass: 'btn-blue',
					action: function () {

						appAjax({
							url		: "<?= site_url('pylon/push') ?>",
							data	: {
								'lead_id' 	: SALES.leadId,
							},
							onSuccess: function (resp) {

							}
						});

					}
				},
				cancel: function () {
					//close
				},
			}
		});
	});

	// Remarks — inline add (toggle form)
	$(document).on('click', '.sf-remark-toggle', function(e){
		e.preventDefault();
		var type = $(this).data('type');
		var $add = $('.sf-remark-add[data-type="'+type+'"]');
		$add.slideToggle(150);
		$add.find('.sf-remark-input').val('').focus();
	});
	$(document).on('click', '.sf-remark-cancel', function(){
		var $add = $(this).closest('.sf-remark-add');
		$add.find('.sf-remark-input').val('');
		$add.slideUp(150);
	});
	$(document).on('click', '.sf-remark-save', function(){
		var $btn = $(this);
		var type = $btn.data('type');
		var $add = $btn.closest('.sf-remark-add');
		var text = $add.find('.sf-remark-input').val().trim();
		if(!text){ $add.find('.sf-remark-input').addClass('is-invalid').focus(); return; }
		$add.find('.sf-remark-input').removeClass('is-invalid');
		$btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
		$.ajax({
			type:'POST',
			url:"<?= site_url('salesform-api/remarks_form_post') ?>",
			data:{ lead_id:SALES.leadId, remarks_type:type, remarks:text, module:'leads' },
			dataType:'json',
			success:function(res){
				if(res && typeof res==='object' && typeof refreshCsrfFromResponse==='function') refreshCsrfFromResponse(res);
				if(res && res.error==='No'){
					$add.find('.sf-remark-input').val('');
					$add.slideUp(150);
					SALES.cache[type]=null;
					SALES.loaded.delete(type);
					loadSection(type);
				} else {
					if(typeof show_error_alert==='function') show_error_alert('Error', res.message||'Something went wrong.');
				}
			},
			error:function(){ if(typeof show_error_alert==='function') show_error_alert('Error','Something went wrong.'); },
			complete:function(){ $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save'); }
		});
	});
	
	
	// 1) Click on green circle => open modal with default date (today)
    $(document).on("click", ".js-task-complete", function (e) {
       
	   e.preventDefault();

        var card = $(this).closest("[data-lt-id]");
        var id   = card.data("lt-id") || 0;

        if (!id ) {
            return;
        }
		
		var task_closer_box = $.confirm({
			title: 'Close task',
			content: '<form id="task_closer_form">'+
				'<div class="row">'+
					'<div class="col-12 mt-3">'+
						'<div class="sf-field">'+
							'<label>Task completed date</label>'+
							'<input type="text" name="completed_on" value="" class="form-control form-control-sm js-flatpickr" placeholder="Select date">'+
							'<div class="invalid-feedback d-block" data-field="completed_on"></div>'+
						'</div>'+
					'</div>'+
				'</div>'+
			'</form>',
			onContentReady: function () {
				
				// init flatpickr
				const fp = this.$content.find('.js-flatpickr').flatpickr({
					dateFormat: "d-M-Y",
					maxDate: "today",
					allowInput: true,
					defaultDate: new Date(),
					onOpen: function(selectedDates, dateStr, instance) {
						instance.calendarContainer.classList.add("fp-top-most");
					}
				});
				
			},
			buttons: {
				Proceed: {
					text : 'PROCEED',
					action : function(){
						
						var completed_on = this.$content.find('#task_closer_form [name="completed_on"]').val();
						
						if(completed_on == ""){
							$.alert("Please provide task completed date");
							return false;
						}
						
						$.ajax({
							type	: "POST",
							url		: "<?php echo base_url('salesform-api/mark-task-complete')?>",    
							data	: {
								'lead_id' 		: SALES.leadId,
								'task_id' 		: id,
								'completed_on' 	: completed_on,
							},
							dataType : 'json',
							success: function( response ) {
								
								task_closer_box.close();
								$.alert({
									title: false,
									content: response.message,
									autoClose: 'Cancel|1000',
									buttons: {
										Cancel: {
											text: 'Close',
											action: function () {
												
												SALES.cache['tasks'] = null;
												SALES.loaded.delete('tasks');
												loadSection('tasks');
												task_closer_box.close();
											}
										}
									}
								});
							}
						});
						return false;
					}
				},
				Cancel: {
					text: 'Cancel',
					action: function () {
					}
				}
			}
		});
		
    });
	
	// View task log
	$(document).on("click", ".js-task-log", function (e) {
		
		e.preventDefault();

		var id = $(this).closest("[data-lt-id]").data("lt-id") || 0;
		
		safeOffcanvas({
			title		: 'Task log',
			url			: "<?php echo site_url('salesform-api/task-log');?>",
			method		: 'POST',
			postData 	: {
				'lead_id' 	: SALES.leadId,
				'task_id'	: id
			},
			
		});
		
	});
	
	// Lead-level task log (all tasks for this lead)
	$(document).on("click", ".js-lead-task-log", function (e) {

		e.preventDefault();

		safeOffcanvas({
			title    : 'Task activity log',
			url      : "<?php echo site_url('salesform-api/lead-task-log');?>",
			method   : 'POST',
			postData : {
				'lead_id': SALES.leadId
			}
		});

	});
	
	// Re-open task from Closed section
	$(document).on("click", ".js-task-reopen", function (e) {

		e.preventDefault();

		var id = $(this).closest("[data-lt-id]").data("lt-id");
		if (!id) return;

		$.confirm({
			title: 'Re-open task',
			content: 'Do you want to move this task back to open tasks?',
			buttons: {
				Yes: {
					btnClass: 'btn-primary',
					action: function () {
						$.ajax({
							type: "POST",
							url: "<?php echo base_url('salesform-api/reopen-task')?>",
							data: {
								'lead_id': SALES.leadId,
								'task_id': id
							},
							dataType: 'json',
							success: function (response) {
								$.alert({
									title: false,
									content: response.message,
									autoClose: 'close|1000',
									buttons: {
										close: {
											text: 'Close',
											action: function () {
												SALES.cache['tasks'] = null;
												SALES.loaded.delete('tasks');
												loadSection('tasks');
											}
										}
									}
								});
							}
						});
					}
				},
				Cancel: function () {}
			}
		});

	});
	
	// Reminder
    $(document).on("click",".js-task-reminder",function(e){
        e.preventDefault();

        var id = $(this).closest("[data-lt-id]").data("lt-id");
		
        safeOffcanvas({
			title		: "Task reminder",
			url			: "<?= site_url('salesform-api/task-reminder') ?>",
			method		: 'POST',
			postData 	: {
				'lead_id' 	: SALES.leadId,
				'task_id'	: id
			},
			size	: '70%',
			onSuccess: function(){
				SALES.cache['tasks'] = null;
				SALES.loaded.delete('tasks');
				loadSection('tasks');
			}
		});
		
    });
	
	 // submit reminder form via AJAX
    $(document).on('submit', '#task_reminder_form', function (e) {
        
		e.preventDefault();

        var $form = $(this);

        $.ajax({
            type    : 'POST',
            url     : "<?php echo base_url('salesform-api/task-reminder-save'); ?>",
            data    : $form.serialize(),
            dataType: 'json',
            success : function (resp) {

                $.alert({
                    title: false,
                    content: resp.message || 'Saved',
                    autoClose: 'Close|1200',
                    buttons: {
                        Close: {
                            text: 'Close',
                            action: function () {

                                // refresh Tasks section safely
                                try {
                                    if (window.SALES && window.SALES.cache &&
                                        window.SALES.loaded && typeof window.loadSection === 'function') {

                                        window.SALES.cache['tasks'] = null;
                                        if (typeof window.SALES.loaded.delete === 'function') {
                                            window.SALES.loaded.delete('tasks');
                                        }
                                        window.loadSection('tasks');
                                    } else {
                                        window.location.reload();
                                    }
                                } catch (e) {
                                    window.location.reload();
                                }

                                if (window.AppOffcanvas && typeof AppOffcanvas.close === 'function') {
                                    AppOffcanvas.close();
                                }
                            }
                        }
                    }
                });
            }
        });
    });
	
	// ── Section nav scroll ──
	$(document).on('click','[data-section-scroll]',function(){
		var key=$(this).data('section-scroll');
		var $el=$('#sec_'+key);
		if($el.length){
			$('html,body').animate({scrollTop:$el.offset().top-110},350);
			$('.sf-nav-pill').removeClass('active');
			$('[data-section-scroll="'+key+'"]').addClass('active');
			// scroll pill into view
			var pill=this,wrap=pill.closest('.sf-bar-nav');
			if(wrap) pill.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});
		}
	});

	// Scroll spy: highlight active pill
	var navTimer;
	$(window).on('scroll',function(){
		clearTimeout(navTimer);
		navTimer=setTimeout(function(){
			var scrollTop=$(window).scrollTop()+140;
			var found=false;
			$($('.sale-section').get().reverse()).each(function(){
				if(found) return;
				var $s=$(this),top=$s.offset().top,key=$s.data('section');
				if(scrollTop>=top){
					$('.sf-nav-pill').removeClass('active');
					$('.sf-nav-pill[data-section-scroll="'+key+'"]').addClass('active');
					// auto-scroll pill into view
					var pill=document.querySelector('.sf-nav-pill.active');
					if(pill){var wrap=pill.closest('.sf-bar-nav');if(wrap) pill.scrollIntoView({behavior:'smooth',block:'nearest',inline:'center'});}
					found=true;
				}
			});
		},80);
	});

	// ── Dynamic page title ──
	(function(){
		var name = (window.SF_CUST_NAME || '').trim();
		if(name){
			document.title = SALES.leadId + ' : ' + name;
		}
	})();

	// ── Keyboard shortcuts: Ctrl+S Save, Ctrl+U Scroll Up, Ctrl+D Scroll Down ──
	$(document).on('keydown', function(e){
		var key = e.key ? e.key.toLowerCase() : '';

		// Esc — close salesform (only if no modal/offcanvas/dialog is open)
		if(key === 'escape'){
			if($('.jconfirm').length || $('.offcanvas.show').length || $('.modal.show').length) return;
			e.preventDefault();
			window.goBack();
			return;
		}

		var isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
		var mod = isMac ? e.metaKey : e.ctrlKey;
		if(!mod) return;

		if(key === 's'){
			e.preventDefault();
			$('#save_form').trigger('click');
		} else if(key === 'u'){
			e.preventDefault();
			$('html,body').animate({scrollTop: 0}, 600);
		} else if(key === 'd'){
			e.preventDefault();
			$('html,body').animate({scrollTop: $(document).height()}, 600);
		}
	});

	// ── Scroll to top/bottom arrows ──
	(function(){
		var $up   = $('#sfScrollUp');
		var $down = $('#sfScrollDown');

		$(window).on('scroll', function(){
			var scrollTop = $(window).scrollTop();
			var docHeight = $(document).height();
			var winHeight = $(window).height();

			// Show up arrow when scrolled down 300px
			$up.toggleClass('show', scrollTop > 300);

			// Show down arrow when NOT near bottom
			$down.toggleClass('show', scrollTop + winHeight < docHeight - 300);
		});

		$up.on('click', function(){
			$('html,body').animate({scrollTop: 0}, 600);
		});
		$down.on('click', function(){
			$('html,body').animate({scrollTop: $(document).height()}, 600);
		});

		// Trigger initial check
		$(window).trigger('scroll');
	})();

	// Global goBack function (used by Close button and Esc key)
	window.goBack = function(){
		window.close();
		setTimeout(function(){ window.location.href = BASE_URL + '/leads'; }, 300);
	};

	// ── View Mode: Scroll vs Tab (multi-select) ──
	(function(){
		var $page       = $('.sf-page');
		var $toggle     = $('#sfViewToggle');
		var $sections   = $('.sale-section');
		var $pills      = $('.sf-nav-pill');
		var $info       = $('#sfTabInfo');
		var sectionKeys = SALES.sections;
		var isTabMode   = false;
		var selected    = {}; // key → true/false

		// Load saved preference
		var saved     = localStorage.getItem('sf_view_mode');
		var savedTabs = null;
		try { savedTabs = JSON.parse(localStorage.getItem('sf_tab_selected')); } catch(e){}
		var isMobile  = window.innerWidth <= 1024;

		if(saved === 'tab' || (saved === null && isMobile)){
			enableTabMode();
		}

		// Toggle button
		$toggle.on('click', function(){
			if(isTabMode){
				disableTabMode();
				localStorage.setItem('sf_view_mode', 'scroll');
			} else {
				enableTabMode();
				localStorage.setItem('sf_view_mode', 'tab');
			}
		});

		function enableTabMode(){
			isTabMode = true;
			$page.addClass('sf-tab-mode').removeClass('sf-auto-tab');
			$toggle.addClass('tab-active').attr('title','Switch to scroll view');

			// Restore saved selection or default to all selected
			if(savedTabs && typeof savedTabs === 'object'){
				selected = savedTabs;
			} else {
				sectionKeys.forEach(function(k){ selected[k] = true; });
			}

			applySelection();
		}

		function disableTabMode(){
			isTabMode = false;
			$page.removeClass('sf-tab-mode sf-auto-tab');
			$toggle.removeClass('tab-active').attr('title','Switch to tab view');
			$sections.removeClass('sf-tab-selected');
			$pills.removeClass('selected');
		}

		function applySelection(){
			var count = 0;
			$sections.removeClass('sf-tab-selected');
			$pills.removeClass('selected');

			sectionKeys.forEach(function(key){
				if(selected[key]){
					$('#sec_' + key).addClass('sf-tab-selected');
					$('.sf-nav-pill[data-section-scroll="'+key+'"]').addClass('selected');
					count++;

					// Load if not loaded
					if(!SALES.loaded.has(key)){
						SALES.loaded.add(key);
						loadSection(key);
					}
				}
			});

			$info.text(count + ' of ' + sectionKeys.length + ' sections visible');
			localStorage.setItem('sf_tab_selected', JSON.stringify(selected));
		}

		// Pill click in tab mode: toggle selection
		$(document).on('click', '[data-section-scroll]', function(e){
			if(!isTabMode && !$page.hasClass('sf-auto-tab')) return;
			e.preventDefault();
			e.stopImmediatePropagation();

			var key = $(this).data('section-scroll');

			// Toggle this section
			selected[key] = !selected[key];

			// Ensure at least one section is selected
			var anySelected = sectionKeys.some(function(k){ return selected[k]; });
			if(!anySelected){
				selected[key] = true;
				$.alert({title:'Cannot Deselect',content:'At least one section must be visible.',type:'orange'});
			}

			applySelection();

			// Scroll to this section if it was just enabled
			if(selected[key]){
				setTimeout(function(){
					var $el = $('#sec_' + key);
					if($el.length) $('html,body').animate({scrollTop: $el.offset().top - 80}, 300);
				}, 100);
			}
		});

		// "Select All" / "Deselect All" via double-click on toggle
		$toggle.on('dblclick', function(){
			if(!isTabMode) return;
			var allSelected = sectionKeys.every(function(k){ return selected[k]; });
			if(allSelected){
				// Deselect all except first
				sectionKeys.forEach(function(k,i){ selected[k] = (i === 0); });
			} else {
				// Select all
				sectionKeys.forEach(function(k){ selected[k] = true; });
			}
			applySelection();
		});

		// Responsive
		$(window).on('resize', function(){
			var nowMobile = window.innerWidth <= 1024;
			var userPref  = localStorage.getItem('sf_view_mode');
			if(nowMobile && !isTabMode && userPref !== 'scroll') enableTabMode();
			else if(!nowMobile && isTabMode && userPref !== 'tab') disableTabMode();
		});
	})();

	// Expose for dynamically loaded section scripts
	window.SALES = SALES;
	window.loadSection = loadSection;

})();
</script>
