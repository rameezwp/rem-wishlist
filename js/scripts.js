jQuery(document).ready(function($) {

	var vars = rem_wishlist_var;
	var key = 'rem_wishlist_properties_test';
	var logged_in = vars.logged_in === 'yes' || $('body').hasClass('logged-in');

	/*
	 *
	 * SAVED PROPERTIES ( LOCAL STORAGE, AND THE PROFILE OF LOGGED IN USERS )
	 *
	*/
	function get_ids() {
		// ids can be saved as numbers or strings, so they are always compared as strings
		return (store.get(key) || []).map(String);
	}

	function save_ids(ids, skip_profile) {
		if (ids.length) {
			store.set(key, ids);
		} else {
			store.remove(key);
		}
		if (logged_in && vars.nonce && !skip_profile) {
			$.post(vars.ajaxurl, { action: 'wishlist_in_user_profile', nonce: vars.nonce, property_ids: ids });
		}
		mark_buttons();
		show_count();
	}

	function add_id(id) {
		var ids = get_ids();
		if (ids.indexOf(String(id)) === -1) {
			ids.push(String(id));
		}
		save_ids(ids);
	}

	function remove_id(id) {
		save_ids(get_ids().filter(function(saved) {
			return saved !== String(id);
		}));
	}

	// The profile fills an empty browser, for example on a new device.
	if (logged_in && !get_ids().length && vars.saved_ids && vars.saved_ids.length) {
		store.set(key, vars.saved_ids.map(String));
	}

	/*
	 *
	 * HEART BUTTONS AND THE NUMBER OF SAVED PROPERTIES
	 *
	*/
	function mark_buttons() {
		var ids = get_ids();
		$('.rem-wishlist-btn').each(function() {
			var btn = $(this);
			var saved = ids.indexOf(String(btn.data('id'))) !== -1;
			if (btn.data('wl-saved') === saved) {
				return;
			}
			var first = btn.data('wl-saved') === undefined;
			btn.data('wl-saved', saved).attr({ role: 'button', 'aria-pressed': saved ? 'true' : 'false' });
			if (first && !saved) {
				return;
			}
			var title = saved ? vars.icon_title_attr_remove : vars.icon_title_attr_added;
			var icon = $('<i>').addClass(saved ? 'fas fa-heart' : 'far fa-heart');
			btn.empty().append(icon).toggleClass('active', saved);
			if ($('body').hasClass('single-rem_property') && !btn.data('wl-icon-only')) {
				btn.append(document.createTextNode(' ' + title));
			}
			btn.attr({ title: title, 'data-original-title': title });
		});
	}

	function show_count() {
		var count = get_ids().length;
		$('.rem-wl-count-number').text(count).prop('hidden', !count);
	}

	mark_buttons();
	show_count();
	// Search results and other lists can load later.
	$(document).ajaxComplete(mark_buttons);

	/*
	 *
	 * MESSAGE AFTER ADDING OR REMOVING
	 *
	*/
	var toast, timer;
	function notice(title, text, undo) {
		if (vars.notice === 'popup') {
			swal({ title: title, text: text, timer: 2000, icon: 'success', button: false });
			return;
		}
		if (!toast) {
			toast = $('<div class="rem-wl-toast" hidden><span role="status"></span><button type="button"></button></div>').appendTo('body');
			toast.find('button').text(vars.undo);
			toast.on('mouseenter focusin', function() { clearTimeout(timer); });
			toast.on('mouseleave focusout', hide_later);
		}
		toast.prop('hidden', false).find('span').text(text);
		toast.find('button').off('click').on('click', function() {
			toast.prop('hidden', true);
			undo();
		});
		hide_later();
	}

	function hide_later() {
		clearTimeout(timer);
		timer = setTimeout(function() { toast.prop('hidden', true); }, 6000);
	}

	$(document).on('click', '.rem-wishlist-btn', function(event) {
		event.preventDefault();
		var id = $(this).data('id');
		if (get_ids().indexOf(String(id)) === -1) {
			add_id(id);
			notice(vars.add_property_title, vars.add_property_text, function() { remove_id(id); });
		} else {
			remove_id(id);
			notice(vars.removed_property_title, vars.removed_property_text, function() { add_id(id); });
		}
	});

	/*
	 *
	 * WISHLIST PAGE, FOR THE TABLE AND FOR THE CARDS
	 *
	*/
	var box = $('.wishlist-box').first();
	if (!box.length) {
		return;
	}
	var cards = box.data('layout') === 'cards';
	var list = cards ? box.find('.rem-wl-cards') : box.find('.wishlist_table_boday');
	var item = cards ? '.rem-wl-card' : 'tr';

	function show_empty() {
		$('.rem-loading-img', box).hide();
		if (cards) {
			box.find('.rem-wl-split, .rem-wl-mobile').prop('hidden', true);
			box.find('.rem-wl-empty').prop('hidden', false);
			$('body').removeClass('rem-wl-mobile-on');
			return;
		}
		box.children().hide();
		box.find('.rem-wl-empty-msg').remove();
		var msg = $('<p class="alert alert-info rem-wl-empty-msg"></p>').append($('<strong>').text(vars.empty_list_msg));
		if (box.data('browse')) {
			msg.append(' ', $('<a>').attr('href', box.data('browse')).text(vars.browse));
		}
		box.append(msg);
	}

	function show_list() {
		$('.rem-loading-img, .loading-table', box).hide();
		if (cards) {
			box.find('.rem-wl-split, .rem-wl-mobile').prop('hidden', false);
			box.find('.rem-wl-empty').prop('hidden', true);
			$('body').addClass('rem-wl-mobile-on');
		} else {
			box.find('.rem-wl-empty-msg').remove();
			box.children().show();
			box.find('.rem-wishlist-table').show();
		}
		update_selection();
	}

	function selected() {
		return list.find('.property-check:checked');
	}

	function update_selection() {
		var all = list.find('.property-check').length;
		var count = selected().length;
		box.find('.rem-wl-all').prop({ checked: all > 0 && count === all, indeterminate: count > 0 && count < all });
		if (!cards) {
			return;
		}
		var agents = {};
		list.find(item).each(function() {
			var on = $(this).find('.property-check').is(':checked');
			$(this).toggleClass('is-selected', on);
			if (on) {
				agents[$(this).data('agent')] = 1;
			}
		});
		agents = Object.keys(agents).length;
		box.find('.rem-wl-selected, .rem-wl-mobile span').text(vars.selected.replace('%1$d', count).replace('%2$d', all));
		box.find('.rem-wl-agents').text(!count ? vars.agents_none : agents === 1 ? vars.agents_one : vars.agents_many.replace('%d', agents));
		box.find('.rem-wl-send').prop('disabled', !count).text(!count ? vars.ask_none : count === 1 ? vars.ask_one : vars.ask_many.replace('%d', count));
	}

	var ids = get_ids();
	if (!ids.length) {
		show_empty();
	} else {
		$('.rem-loading-img', box).css('display', cards ? 'block' : 'inline-block');
		$.post(vars.ajaxurl, { action: 'rem_get_wishlist_properties', property_ids: ids, layout: cards ? 'cards' : 'table' }, function(resp) {
			list.html(resp.html);
			// Properties that no longer exist leave the wishlist.
			if (resp.ids.length !== ids.length) {
				save_ids(resp.ids.map(String));
			}
			if (resp.ids.length) {
				show_list();
			} else {
				show_empty();
			}
		});
	}

	box.on('change', '.rem-wl-all', function() {
		list.find('.property-check').prop('checked', $(this).is(':checked'));
		update_selection();
	});
	box.on('change', '.property-check', update_selection);

	box.on('click', '.remove-property-btn', function(event) {
		event.preventDefault();
		var id = $(this).data('id');
		var row = $(this).closest(item);
		var next = row.next(item).length ? row.next(item) : row.prev(item);
		remove_id(id);
		row.detach();
		if (list.find(item).length) {
			update_selection();
			next.find('.remove-property-btn').trigger('focus');
		} else {
			show_empty();
		}
		if (vars.notice === 'popup' && !cards) {
			return; // as before: the table never showed a popup here
		}
		notice(vars.removed_property_title, vars.removed_property_text, function() {
			add_id(id);
			list.append(row);
			show_list();
		});
	});

	/*
	 *
	 * INQUIRY FORM
	 *
	*/
	box.on('submit', '.rem-wishlist-inquiry-frm, .rem-wl-form', function(event) {
		event.preventDefault();
		var form = $(this);
		var picked = selected().map(function() { return $(this).val(); }).get();
		if (!picked.length) {
			swal({ title: vars.form_property_empty_title, text: vars.form_property_empty_text, timer: 2000, button: false });
			return;
		}
		var button = form.find('[type=submit]').prop('disabled', true);
		var loader = form.find('.form-loader').css('display', 'inline-block');
		var result = cards ? form.find('.rem-wl-result').removeClass('is-error').text('') : box.find('.responce-mesages').empty();
		if (cards) {
			button.text(vars.sending);
		}

		$.post(vars.ajaxurl, form.serialize() + '&ids=' + picked.join(',')).done(function(resp) {
			var all = $.map(resp, function(val) { return val; });
			var failed = all.filter(function(val) { return val.status === 'Fail'; });
			if (all.length && !failed.length) {
				form.trigger('reset');
			}
			if (cards) {
				result.toggleClass('is-error', !all.length || failed.length > 0);
				if (!all.length || failed.length === all.length) {
					result.text(vars.send_failed);
				} else if (failed.length) {
					result.text(vars.send_partly.replace('%s', failed.map(function(val) { return val.title; }).join(', ')));
				} else {
					result.text(vars.sent);
				}
				return;
			}
			if (!all.length) {
				result.append($('<p class="alert alert-danger">').text(vars.send_failed));
			}
			all.forEach(function(val) {
				result.append($('<p>').addClass('alert ' + (val.status === 'Fail' ? 'alert-danger' : 'alert-success')).append($('<strong>').html(val.msg)));
			});
		}).fail(function() {
			if (cards) {
				result.addClass('is-error').text(vars.send_failed);
			} else {
				result.append($('<p class="alert alert-danger">').text(vars.send_failed));
			}
		}).always(function() {
			loader.hide();
			button.prop('disabled', false);
			update_selection();
		});
	});
});
