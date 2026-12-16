/**
 * Academic Certificate Manager — visual layout designer & studio UI (manager settings).
 */
(function($) {
	'use strict';

	var BLOCKS = ['header', 'body', 'footer', 'code', 'qr', 'signature', 'seal'];
	var BLOCK_LABELS = {
		header: 'Header',
		body: 'Body',
		footer: 'Footer',
		code: 'Code',
		qr: 'QR Code',
		signature: 'Signature',
		seal: 'Seal / Logo'
	};

	function Designer($root) {
		this.$root = $root;
		this.type = $root.data('type');
		this.$canvas = $root.find('.acm-canvas');
		this.$presetOverlay = $root.find('.acm-preset-overlay');
		this.$snapGuideV = $root.find('.acm-snap-guide-v');
		this.$bg = $root.find('.acm-bg-preview');
		this.$layoutInput = $('#layout' + capitalize(this.type));
		this.layout = parseLayout(this.$layoutInput.val());
		this.history = [JSON.stringify(this.layout)];
		this.historyIdx = 0;
		this.init();
	}

	Designer.prototype.init = function() {
		var self = this;
		this.bindFields();
		this.renderBlocks();
		this.updateAllBlockText();
		this.loadBackground();
		this.applyPresetPreview();

		this.$root.find('.acm-bg-upload').on('change', function(e) {
			self.previewLocalFile(e.target.files[0]);
		});

		this.$root.find('.acm-use-default-bg').on('click', function(e) {
			e.preventDefault();
			var url = $('#acmDefaultBgUrl').val();
			if (url) {
				self.$bg.attr('src', url).show();
			}
		});

		this.$root.find('.acm-undo-btn').on('click', function() {
			self.undo();
		});
		this.$root.find('.acm-redo-btn').on('click', function() {
			self.redo();
		});

		this.$root.find('.acm-block-toggle').each(function() {
			var block = $(this).data('block');
			var visible = !!(self.layout[block] && self.layout[block].visible);
			$(this).prop('checked', visible);
		}).on('change', function() {
			var block = $(this).data('block');
			var visible = $(this).is(':checked');
			self.layout[block] = self.layout[block] || {};
			self.layout[block].visible = visible;
			self.saveLayout();
			self.renderBlocks();
			self.updateAllBlockText();
		});

		this.updateUndoRedoButtons();

		$(window).on('resize.acmDesigner', debounce(function() {
			self.positionBlocksFromLayout();
		}, 150));
	};

	Designer.prototype.bindFields = function() {
		var self = this;
		var map = this.getFieldMap();

		$.each(map, function(block, selector) {
			$(document).on('input change', selector, function() {
				self.updateBlockText(block);
			});
		});

		$('#includeQRCode').on('change', function() {
			var visible = $(this).is(':checked');
			self.layout.code.visible = visible;
			self.layout.qr.visible = visible;
			self.$canvas.find('.acm-block-code, .acm-block-qr').toggle(visible);
			self.saveLayout();
		});
	};

	Designer.prototype.getFieldMap = function() {
		var p = this.type;
		if (p === 'reviewer') {
			return {
				header: '[id^="headerText"]',
				body: '[id^="bodyTemplate"]',
				footer: '[id^="footerText"]'
			};
		}
		if (p === 'acceptance') {
			return {
				header: '[id^="acceptanceHeaderText"]',
				body: '[id^="acceptanceBodyTemplate"]',
				footer: '[id^="acceptanceFooterText"]'
			};
		}
		if (p === 'author') {
			return {
				header: '[id^="authorHeaderText"]',
				body: '[id^="authorBodyTemplate"]',
				footer: '[id^="authorFooterText"]'
			};
		}
		return {
			header: '[id^="editorHeaderText"]',
			body: '[id^="editorBodyTemplate"]',
			footer: '[id^="editorFooterText"]'
		};
	};

	Designer.prototype.renderBlocks = function() {
		var self = this;
		var $canvas = this.$canvas;
		$canvas.find('.acm-block').remove();

		var includeCode = $('#includeQRCode').is(':checked');
		if (this.layout.code) {
			this.layout.code.visible = includeCode;
		}
		if (this.layout.qr) {
			this.layout.qr.visible = includeCode;
		}

		$.each(BLOCKS, function(_, block) {
			if ((block === 'code' || block === 'qr') && !includeCode) {
				return;
			}
			if ((block === 'signature' || block === 'seal') && !(self.layout[block] && self.layout[block].visible)) {
				return;
			}
			var $el = $('<div/>', {
				'class': 'acm-block acm-block-' + block,
				'data-block': block,
				'title': BLOCK_LABELS[block]
			});
			$el.append($('<span/>', {'class': 'acm-block-label', text: BLOCK_LABELS[block]}));
			$el.append($('<div/>', {'class': 'acm-block-content'}));
			$canvas.append($el);

			if ($.fn.draggable) {
				$el.draggable({
					containment: $canvas,
					cursor: 'move',
					drag: function(event, ui) {
						var cw = $canvas.innerWidth();
						var w = $(this).outerWidth();
						var center = ui.position.left + (w / 2);
						var mid = cw / 2;
						if (cw > 0 && Math.abs(center - mid) < 8) {
							ui.position.left = mid - (w / 2);
							self.$snapGuideV.addClass('is-active');
						} else {
							self.$snapGuideV.removeClass('is-active');
						}
					},
					stop: function() {
						self.$snapGuideV.removeClass('is-active');
						self.layoutFromDom();
						self.saveLayout();
					}
				});
			}
		});

		this.positionBlocksFromLayout();
		this.applyDesignerStyles();
	};

	Designer.prototype.positionBlocksFromLayout = function() {
		var self = this;
		var cw = this.$canvas.innerWidth();
		var ch = this.$canvas.innerHeight();
		if (!cw || !ch) {
			return;
		}

		$.each(BLOCKS, function(_, block) {
			var cfg = self.layout[block];
			if (!cfg) {
				return;
			}
			var $el = self.$canvas.find('.acm-block-' + block);
			if (!$el.length) {
				return;
			}
			var w = (cfg.w / 100) * cw;
			var left = (cfg.x / 100) * cw;
			var top = (cfg.y / 100) * ch;
			$el.css({
				width: w + 'px',
				left: left + 'px',
				top: top + 'px',
				textAlign: alignToCss(cfg.align)
			});
		});
	};

	Designer.prototype.layoutFromDom = function() {
		var self = this;
		var cw = this.$canvas.innerWidth();
		var ch = this.$canvas.innerHeight();
		if (!cw || !ch) {
			return;
		}

		this.$canvas.find('.acm-block').each(function() {
			var block = $(this).data('block');
			var pos = $(this).position();
			var w = $(this).outerWidth();
			self.layout[block] = self.layout[block] || {};
			self.layout[block].x = clamp((pos.left / cw) * 100, 0, 95);
			self.layout[block].y = clamp((pos.top / ch) * 100, 0, 95);
			self.layout[block].w = clamp((w / cw) * 100, 10, 100);
		});
	};

	Designer.prototype.updateAllBlockText = function() {
		var self = this;
		$.each(BLOCKS, function(_, block) {
			if (block !== 'code' && block !== 'qr' && block !== 'signature' && block !== 'seal') {
				self.updateBlockText(block);
			}
		});
		this.$canvas.find('.acm-block-code .acm-block-content').text('No: ACM-REV-2026-000001  |  Code: PREVIEW12345');
		this.$canvas.find('.acm-block-qr .acm-block-content').html('<div class="acm-qr-placeholder">QR</div>');

		var sigUrl = $('#acmSignatureUrl').val();
		var $sigContent = this.$canvas.find('.acm-block-signature .acm-block-content');
		if (sigUrl) {
			$sigContent.empty().append($('<img/>', {'class': 'acm-overlay-img-preview', src: sigUrl, alt: 'Signature'}));
		} else {
			$sigContent.text('Signature Image');
		}

		var sealUrl = $('#acmSealUrl').val();
		var $sealContent = this.$canvas.find('.acm-block-seal .acm-block-content');
		if (sealUrl) {
			$sealContent.empty().append($('<img/>', {'class': 'acm-overlay-img-preview', src: sealUrl, alt: 'Seal'}));
		} else {
			$sealContent.text('Journal Seal');
		}
	};

	Designer.prototype.updateBlockText = function(block) {
		if (block === 'code') {
			return;
		}
		var map = this.getFieldMap();
		var selector = map[block];
		if (!selector) {
			return;
		}
		var val = $(selector).not('[style*="display:none"]').filter('textarea, input').first().val() || '';
		val = val.replace(/\{\{\?[a-zA-Z0-9_]+\}\}/g, '').replace(/\{\{\/[a-zA-Z0-9_]+\}\}/g, '');
		val = val.replace(/\{\{\$[^}]+\}\}/g, '…');
		if (!val.trim()) {
			val = BLOCK_LABELS[block];
		}
		this.$canvas.find('.acm-block-' + block + ' .acm-block-content').text(val.substring(0, 200));
	};

	Designer.prototype.loadBackground = function() {
		var bgField = this.$root.data('bg-field');
		var url = $('#acmBgUrl_' + bgField).val();
		if (!url) {
			url = $('#acmDefaultBgUrl').val();
		}
		if (url) {
			this.$bg.attr('src', url).show();
		}
	};

	Designer.prototype.previewLocalFile = function(file) {
		if (!file || !file.type.match('image.*')) {
			return;
		}
		var reader = new FileReader();
		var self = this;
		reader.onload = function(e) {
			self.$bg.attr('src', e.target.result).show();
		};
		reader.readAsDataURL(file);
	};

	Designer.prototype.applyPresetPreview = function() {
		var orientation = $('[id^="pageOrientation"]').val() || 'L';
		this.$canvas.toggleClass('is-portrait', orientation === 'P');
		var preset = $('#templatePreset').val() || 'custom';
		this.$presetOverlay
			.removeClass('is-classic is-modern is-academic is-minimal is-corporate')
			.toggle(preset !== 'custom');
		if (preset !== 'custom') {
			this.$presetOverlay.addClass('is-' + preset);
		}
		this.positionBlocksFromLayout();
	};

	Designer.prototype.applyPresetConfig = function(presetObj, applyTexts) {
		if (!presetObj) {
			this.applyPresetPreview();
			return;
		}
		if (presetObj.layouts) {
			this.layout = $.extend(true, {}, presetObj.layouts);
			var includeCode = $('#includeQRCode').is(':checked');
			if (this.layout.code) {
				this.layout.code.visible = includeCode;
			}
			this.saveLayout();
			this.renderBlocks();
		}
		if (applyTexts && presetObj.texts && presetObj.texts[this.type]) {
			var map = this.getFieldMap();
			var t = presetObj.texts[this.type];
			if (map.header && t.header !== undefined) {
				$(map.header).not('[style*="display:none"]').filter('input, textarea').first().val(t.header);
			}
			if (map.body && t.body !== undefined) {
				$(map.body).not('[style*="display:none"]').filter('textarea, input').first().val(t.body);
			}
			if (map.footer && t.footer !== undefined) {
				$(map.footer).not('[style*="display:none"]').filter('textarea, input').first().val(t.footer);
			}
		}
		this.updateAllBlockText();
		this.applyPresetPreview();
		this.applyDesignerStyles();
	};

	Designer.prototype.applyDesignerStyles = function() {
		var r = parseInt($('[id^="textColorR"]').val(), 10) || 0;
		var g = parseInt($('[id^="textColorG"]').val(), 10) || 0;
		var b = parseInt($('[id^="textColorB"]').val(), 10) || 0;
		var size = parseInt($('[id^="fontSize"]').val(), 10) || 12;
		var family = $('[id^="fontFamily"]').val() || 'dejavusans';
		var cssFamily = family === 'times' ? 'Times New Roman, Georgia, serif' : (family === 'courier' ? 'Courier New, monospace' : 'DejaVu Sans, Helvetica, Arial, sans-serif');

		this.$canvas.find('.acm-block-content').css({
			color: 'rgb(' + r + ',' + g + ',' + b + ')',
			fontFamily: cssFamily,
			fontSize: Math.max(8, Math.round(size * 0.85)) + 'px'
		});
		this.$canvas.find('.acm-block-header .acm-block-content').css('fontSize', Math.max(10, Math.round(size * 1.6)) + 'px');
	};

	Designer.prototype.saveLayout = function(skipHistory) {
		var serialized = JSON.stringify(this.layout);
		this.$layoutInput.val(serialized);
		if (!skipHistory && this.history && this.history[this.historyIdx] !== serialized) {
			this.history = this.history.slice(0, this.historyIdx + 1);
			this.history.push(serialized);
			if (this.history.length > 30) {
				this.history.shift();
			}
			this.historyIdx = this.history.length - 1;
			this.updateUndoRedoButtons();
		}
	};

	Designer.prototype.undo = function() {
		if (!this.history || this.historyIdx <= 0) {
			return;
		}
		this.historyIdx--;
		this.layout = parseLayout(this.history[this.historyIdx]);
		this.saveLayout(true);
		this.renderBlocks();
		this.updateAllBlockText();
		this.updateUndoRedoButtons();
	};

	Designer.prototype.redo = function() {
		if (!this.history || this.historyIdx >= this.history.length - 1) {
			return;
		}
		this.historyIdx++;
		this.layout = parseLayout(this.history[this.historyIdx]);
		this.saveLayout(true);
		this.renderBlocks();
		this.updateAllBlockText();
		this.updateUndoRedoButtons();
	};

	Designer.prototype.updateUndoRedoButtons = function() {
		this.$root.find('.acm-undo-btn').prop('disabled', !this.history || this.historyIdx <= 0);
		this.$root.find('.acm-redo-btn').prop('disabled', !this.history || this.historyIdx >= this.history.length - 1);
	};

	function parseLayout(raw) {
		var defaults = {
			header: {x: 10, y: 10, w: 80, align: 'C', fontScale: 2.0},
			body: {x: 10, y: 32, w: 80, h: 40, align: 'C', fontScale: 1.167},
			footer: {x: 10, y: 76, w: 80, align: 'C', fontScale: 0.833},
			code: {x: 35, y: 88, w: 30, align: 'C', fontScale: 0.667, visible: true},
			qr: {x: 84, y: 76, w: 11, h: 15, visible: true},
			signature: {x: 66, y: 72, w: 18, h: 10, visible: false},
			seal: {x: 12, y: 72, w: 12, h: 12, visible: false}
		};
		if (!raw) {
			return defaults;
		}
		try {
			var parsed = JSON.parse(raw);
			$.each(defaults, function(k, v) {
				parsed[k] = $.extend({}, v, parsed[k] || {});
			});
			return parsed;
		} catch (e) {
			return defaults;
		}
	}

	function capitalize(s) {
		return s.charAt(0).toUpperCase() + s.slice(1);
	}

	function clamp(n, min, max) {
		return Math.max(min, Math.min(max, n));
	}

	function alignToCss(align) {
		if (align === 'L') return 'left';
		if (align === 'R') return 'right';
		return 'center';
	}

	function debounce(fn, ms) {
		var t;
		return function() {
			clearTimeout(t);
			var args = arguments;
			var ctx = this;
			t = setTimeout(function() { fn.apply(ctx, args); }, ms);
		};
	}

	function initStudioTabs($shell, designers) {
		var tabs = $shell.find('.acm-studio-tab').toArray();
		var panels = $shell.find('.acm-studio-panel').toArray();
		var $formFooter = $shell.find('.acm-form-footer');

		function selectStudioTab(targetTab, moveFocus) {
			var tabKey = targetTab.getAttribute('data-studio-tab');
			tabs.forEach(function(tab) {
				var selected = tab === targetTab;
				tab.setAttribute('aria-selected', selected ? 'true' : 'false');
				tab.tabIndex = selected ? 0 : -1;
				if (selected) {
					tab.setAttribute('focusgroupstart', '');
				} else {
					tab.removeAttribute('focusgroupstart');
				}
			});

			panels.forEach(function(panel) {
				var match = panel.getAttribute('data-studio-panel') === tabKey;
				if (match) {
					panel.removeAttribute('hidden');
				} else {
					panel.setAttribute('hidden', 'until-found');
				}
			});

			if ($formFooter.length) {
				$formFooter.prop('hidden', tabKey === 'tools');
			}

			if (moveFocus) {
				targetTab.focus();
			}

			if (targetTab.scrollIntoView) {
				targetTab.scrollIntoView({block: 'nearest', inline: 'nearest'});
			}

			if (tabKey === 'designer') {
				setTimeout(function() {
					$.each(designers, function(_, d) {
						d.positionBlocksFromLayout();
					});
				}, 0);
			}
		}

		tabs.forEach(function(tab, idx) {
			tab.addEventListener('click', function() {
				selectStudioTab(tab, false);
			});
			tab.addEventListener('keydown', function(e) {
				var nextIdx = null;
				if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
				else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
				else if (e.key === 'Home') nextIdx = 0;
				else if (e.key === 'End') nextIdx = tabs.length - 1;
				if (nextIdx !== null) {
					e.preventDefault();
					selectStudioTab(tabs[nextIdx], true);
				}
			});
		});

		panels.forEach(function(panel) {
			panel.addEventListener('beforematch', function() {
				var key = panel.getAttribute('data-studio-panel');
				var matchingTab = tabs.find(function(t) {
					return t.getAttribute('data-studio-tab') === key;
				});
				if (matchingTab) {
					selectStudioTab(matchingTab, false);
				}
			});
		});

		// Automatically reveal a tab if it contains server-side validation errors
		for (var i = 0; i < panels.length; i++) {
			if ($(panels[i]).find('.error, .pkp_form_error').length > 0) {
				var errKey = panels[i].getAttribute('data-studio-panel');
				var errTab = tabs.find(function(t) { return t.getAttribute('data-studio-tab') === errKey; });
				if (errTab) {
					selectStudioTab(errTab, false);
				}
				break;
			}
		}
	}

	function showStudioToast(message) {
		var $toast = $('#acmStudioToast');
		if (!$toast.length || !message) {
			return;
		}
		$toast.find('.acm-toast-text').text(message);
		$toast.prop('hidden', false);
		clearTimeout($toast.data('hideTimer'));
		$toast.data('hideTimer', setTimeout(function() {
			$toast.prop('hidden', true);
		}, 4000));
	}

	function insertAtCursor($textarea, text) {
		var el = $textarea.get(0);
		if (!el) {
			return;
		}
		var start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
		var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;
		el.value = el.value.slice(0, start) + text + el.value.slice(end);
		el.selectionStart = el.selectionEnd = start + text.length;
		el.focus();
		$textarea.trigger('input');
	}

	window.ACMCertificateDesigner = {
		init: function() {
			var designers = [];
			$('.acm-designer-root').each(function() {
				designers.push(new Designer($(this)));
			});

			var $shell = $('#acm-settings-shell');
			if ($shell.length) {
				initStudioTabs($shell, designers);
			}

			$('.acm-cert-tab').on('click', function(e) {
				e.preventDefault();
				var tab = $(this).data('tab');
				$('.acm-cert-tab').removeClass('is-active').attr('aria-selected', 'false');
				$(this).addClass('is-active').attr('aria-selected', 'true');
				$('.acm-cert-panel').removeClass('is-active');
				$('#acm-panel-' + tab).addClass('is-active');
				$(window).trigger('resize.acmDesigner');
			});

			$('#certificateSettingsForm').on('submit', function() {
				$.each(designers, function(_, d) {
					d.layoutFromDom();
					d.saveLayout();
				});
			});

			$(document).on('keydown.acmUndoRedo', function(e) {
				if (!(e.ctrlKey || e.metaKey) || $(e.target).is('input, textarea, select')) {
					return;
				}
				var activePanel = $('.acm-cert-panel.is-active .acm-designer-root');
				var activeDesigner = null;
				$.each(designers, function(_, d) {
					if (d.$root.is(activePanel)) {
						activeDesigner = d;
					}
				});
				if (!activeDesigner) {
					return;
				}
				if (e.key.toLowerCase() === 'z' && !e.shiftKey) {
					e.preventDefault();
					activeDesigner.undo();
				} else if (e.key.toLowerCase() === 'y' || (e.key.toLowerCase() === 'z' && e.shiftKey)) {
					e.preventDefault();
					activeDesigner.redo();
				}
			});

			$('[id^="fontSize"], [id^="fontFamily"], [id^="textColorR"], [id^="textColorG"], [id^="textColorB"]').on('input change', function() {
				$.each(designers, function(_, d) {
					d.applyDesignerStyles();
				});
			});

			$('[id^="pageOrientation"]').on('change', function() {
				$.each(designers, function(_, d) {
					d.applyPresetPreview();
				});
			});

			// Clickable template variable chips insert into the current panel's body textarea
			$(document).on('click', '.acm-var-chip', function(e) {
				e.preventDefault();
				var $chip = $(this);
				var varText = $chip.data('var');
				var targetPrefix = $chip.data('target');
				var $textarea = $chip.closest('.acm-inspector-drawer').find('textarea[id^="' + targetPrefix + '"]').first();
				if ($textarea.length && varText) {
					insertAtCursor($textarea, varText);
					$chip.addClass('is-inserted');
					setTimeout(function() { $chip.removeClass('is-inserted'); }, 900);
				}
			});

			// Non-inline default template restore link
			$(document).on('click', '.acm-use-default-template', function(e) {
				e.preventDefault();
				var typeId = $(this).data('type');
				var fieldPrefix = $(this).data('target');
				var defaultVal = $('#defaultBodyTemplate_' + typeId).val();
				var $textarea = $(this).closest('.acm-inspector-drawer').find('textarea[id^="' + fieldPrefix + '"]').first();
				if ($textarea.length) {
					$textarea.val(defaultVal).trigger('input');
				}
			});

			var presetsData = {};
			try {
				var rawPresets = $('#acmPresetsData').attr('data-presets') || $('#acmPresetsData').text() || '{}';
				presetsData = JSON.parse(rawPresets);
			} catch (e) {
				presetsData = {};
			}

			$(document).on('click', '.acm-apply-preset-btn', function(e) {
				e.preventDefault();
				var presetId = $(this).data('preset');
				$('#templatePreset').val(presetId);

				$('.acm-preset-card').removeClass('is-selected');
				$('.acm-preset-card[data-preset="' + presetId + '"]').addClass('is-selected');

				// Update button text state across cards
				var applyLabel = $('#acmSettingsI18n .acm-i18n-apply').text() || 'Apply Template';
				var appliedLabel = $('#acmSettingsI18n .acm-i18n-applied').text() || 'Applied';
				$('.acm-apply-preset-btn').text(applyLabel);
				$(this).text(appliedLabel);

				var presetName = $('.acm-preset-card[data-preset="' + presetId + '"] .acm-preset-name').text().trim();
				if (presetName) {
					$('.acm-active-preset-name').text(presetName);
				}

				var presetObj = presetsData[presetId] || null;
				var applyTexts = $('#acmApplyPresetTexts').is(':checked');

				if (presetObj) {
					$('[id^="pageOrientation"]').val(presetObj.pageOrientation).trigger('change');
					$('[id^="fontFamily"]').val(presetObj.fontFamily);
					$('[id^="fontSize"]').val(presetObj.fontSize);
					if (presetObj.textColor && presetObj.textColor.length === 3) {
						$('[id^="textColorR"]').val(presetObj.textColor[0]);
						$('[id^="textColorG"]').val(presetObj.textColor[1]);
						$('[id^="textColorB"]').val(presetObj.textColor[2]);
						var hex = '#' + ((1 << 24) + (presetObj.textColor[0] << 16) + (presetObj.textColor[1] << 8) + presetObj.textColor[2]).toString(16).slice(1);
						$('#colorPicker').val(hex);
						$('#colorPreview').css('background-color', hex);
					}
					if (!$('#includeQRCode').is(':checked')) {
						$('#includeQRCode').prop('checked', true).trigger('change');
					}
				}

				$.each(designers, function(_, d) {
					d.applyPresetConfig(presetObj, applyTexts);
				});

				showStudioToast($('#acmSettingsI18n .acm-i18n-toast').text() || 'Template applied.');
			});
		}
	};

	function initFormControls() {
		var $shell = $('#acm-settings-shell');
		var isStandalone = $shell.attr('data-standalone') === 'true';
		var fileSelected = false;

		if (!isStandalone && $.fn.pkpHandler) {
			$('#certificateSettingsForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
		}

		$('.certificate-background-upload').on('change', function(e) {
			var file = e.target.files[0];
			var $input = $(this);
			if (file) {
				if (!file.type.match('image.*')) {
					alert('Please select an image file (JPEG or PNG)');
					$input.val('');
					return;
				}
				if (file.size > 5 * 1024 * 1024) {
					alert('Image file size must be less than 5MB');
					$input.val('');
					return;
				}
				var previewId = 'preview_' + $input.attr('id');
				if ($('#' + previewId).length === 0) {
					$input.after('<p id="' + previewId + '" class="acm-upload-status"></p>');
				}
				$('#' + previewId).text('Selected: ' + file.name);
				fileSelected = true;
			}
		});

		if (!isStandalone) {
			$('#certificateSettingsForm').on('submit.fileUpload', function(e) {
				if (fileSelected) {
					e.stopImmediatePropagation();
					$(this).off('.pkpHandler');
					this.submit();
					return false;
				}
			});
		}

		function rgbToHex(r, g, b) {
			return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
		}

		function hexToRgb(hex) {
			var result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
			return result ? {
				r: parseInt(result[1], 16),
				g: parseInt(result[2], 16),
				b: parseInt(result[3], 16)
			} : null;
		}

		var $rInput = $('input[id^="textColorR"]');
		var $gInput = $('input[id^="textColorG"]');
		var $bInput = $('input[id^="textColorB"]');

		var r = parseInt($rInput.val(), 10) || 0;
		var g = parseInt($gInput.val(), 10) || 0;
		var b = parseInt($bInput.val(), 10) || 0;
		$('#colorPicker').val(rgbToHex(r, g, b));
		$('#colorPreview').css('background-color', rgbToHex(r, g, b));

		$('#colorPicker').on('input change blur', function() {
			var rgb = hexToRgb($(this).val());
			if (rgb) {
				$rInput.val(rgb.r);
				$gInput.val(rgb.g);
				$bInput.val(rgb.b);
				$('#colorPreview').css('background-color', $(this).val());
			}
		});

		$rInput.add($gInput).add($bInput).on('input change blur', function() {
			var cr = Math.max(0, Math.min(255, parseInt($rInput.val(), 10) || 0));
			var cg = Math.max(0, Math.min(255, parseInt($gInput.val(), 10) || 0));
			var cb = Math.max(0, Math.min(255, parseInt($bInput.val(), 10) || 0));

			$rInput.val(cr);
			$gInput.val(cg);
			$bInput.val(cb);

			$('#colorPicker').val(rgbToHex(cr, cg, cb));
			$('#colorPreview').css('background-color', rgbToHex(cr, cg, cb));
		});
	}

	function initToolsControls() {
		var $urls = $('#acmSettingsUrls');
		var $i18n = $('#acmSettingsI18n');

		function renderAlert($target, type, text) {
			var $box = $('<div/>', {'class': 'acm-alert acm-alert-' + type}).text(text);
			$target.empty().append($box).show();
		}

		$('#generateBatchBtn').on('click', function() {
			var selectedReviewers = $('#batchReviewers').val();
			if (!selectedReviewers || selectedReviewers.length === 0) {
				alert($i18n.find('.acm-i18n-batch-empty').text() || 'Please select at least one reviewer');
				return;
			}

			$('#batchProgress').show();
			$('#generateBatchBtn').prop('disabled', true);

			var csrfToken = $('#certificateSettingsForm input[name="csrfToken"]').val();
			var ajaxUrl = $urls.attr('data-batch-url');

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					reviewerIds: selectedReviewers,
					notify: $('#batchNotify').is(':checked') ? 1 : 0,
					csrfToken: csrfToken
				},
				success: function(response) {
					$('#batchProgress').hide();
					$('#generateBatchBtn').prop('disabled', false);
					try {
						var data = typeof response === 'string' ? JSON.parse(response) : response;
						if (data.status) {
							var generatedCount = data.content && data.content.generated ? data.content.generated : 0;
							if (generatedCount > 0) {
								renderAlert($('#batchResult'), 'success', 'Generated ' + generatedCount + ' certificate(s). Reviewers can now download their certificates.');
								loadRegistry();
							} else {
								renderAlert($('#batchResult'), 'warning', 'No certificates generated. Selected reviewers either already have certificates or lack completed reviews.');
							}
							$('#batchReviewers').val(null).trigger('change');
						} else {
							renderAlert($('#batchResult'), 'error', data.content || 'Failed to generate certificates');
						}
					} catch (e) {
						renderAlert($('#batchResult'), 'error', 'Invalid response format');
					}
				},
				error: function() {
					$('#batchProgress').hide();
					$('#generateBatchBtn').prop('disabled', false);
					renderAlert($('#batchResult'), 'error', $i18n.find('.acm-i18n-batch-error').text() || 'Failed to generate certificates');
				}
			});
		});

		$('#issueAcceptanceBtn').on('click', function() {
			var submissionId = parseInt($('#issueAcceptanceSubmissionId').val(), 10);
			if (!submissionId || submissionId < 1) {
				alert($i18n.find('.acm-i18n-invalid-sub').text() || 'Invalid submission ID');
				return;
			}

			var csrfToken = $('#certificateSettingsForm input[name="csrfToken"]').val();
			var ajaxUrl = $urls.attr('data-acceptance-url');

			$('#issueAcceptanceProgress').show();
			$('#issueAcceptanceBtn').prop('disabled', true);

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: {
					submissionId: submissionId,
					notify: $('#acceptanceNotify').is(':checked') ? 1 : 0,
					csrfToken: csrfToken
				},
				success: function(response) {
					$('#issueAcceptanceProgress').hide();
					$('#issueAcceptanceBtn').prop('disabled', false);
					try {
						var data = typeof response === 'string' ? JSON.parse(response) : response;
						if (data.status) {
							var message = (data.content && data.content.message)
								? data.content.message
								: ($i18n.find('.acm-i18n-acceptance-ok').text() || 'Acceptance certificate issued.');
							renderAlert($('#issueAcceptanceResult'), 'success', message);
							loadRegistry();
						} else {
							renderAlert($('#issueAcceptanceResult'), 'error', data.content || 'Failed');
						}
					} catch (e) {
						renderAlert($('#issueAcceptanceResult'), 'error', 'Invalid response format');
					}
				},
				error: function() {
					$('#issueAcceptanceProgress').hide();
					$('#issueAcceptanceBtn').prop('disabled', false);
					renderAlert($('#issueAcceptanceResult'), 'error', $i18n.find('.acm-i18n-acceptance-error').text() || 'Failed to issue acceptance certificate');
				}
			});
		});

		$('#issueEditorBtn').on('click', function() {
			var userId = parseInt($('#issueEditorUserId').val(), 10);
			if (!userId || userId < 1) {
				alert($i18n.find('.acm-i18n-editor-empty').text() || 'Please select an editor');
				return;
			}
			var submissionId = parseInt($('#issueEditorSubmissionId').val(), 10) || 0;
			var roleType = $('#issueEditorRoleType').val() || '';
			var csrfToken = $('#certificateSettingsForm input[name="csrfToken"]').val();

			$('#issueEditorProgress').show();
			$('#issueEditorBtn').prop('disabled', true);

			$.ajax({
				url: $urls.attr('data-editor-url'),
				type: 'POST',
				data: {
					userId: userId,
					submissionId: submissionId,
					roleType: roleType,
					notify: $('#editorNotify').is(':checked') ? 1 : 0,
					csrfToken: csrfToken
				},
				success: function(response) {
					$('#issueEditorProgress').hide();
					$('#issueEditorBtn').prop('disabled', false);
					try {
						var data = typeof response === 'string' ? JSON.parse(response) : response;
						if (data.status) {
							var msg = (data.content && data.content.message)
								? data.content.message
								: ($i18n.find('.acm-i18n-editor-ok').text() || 'Editorial certificate issued.');
							renderAlert($('#issueEditorResult'), 'success', msg);
							loadRegistry();
						} else {
							renderAlert($('#issueEditorResult'), 'error', data.content || 'Failed');
						}
					} catch (e) {
						renderAlert($('#issueEditorResult'), 'error', 'Invalid response format');
					}
				},
				error: function() {
					$('#issueEditorProgress').hide();
					$('#issueEditorBtn').prop('disabled', false);
					renderAlert($('#issueEditorResult'), 'error', $i18n.find('.acm-i18n-editor-error').text() || 'Failed to issue editorial certificate');
				}
			});
		});

		function loadRegistry() {
			var listUrl = $urls.attr('data-list-url');
			if (!listUrl || !$('#acmRegistryBody').length) {
				return;
			}
			$.ajax({
				url: listUrl,
				type: 'GET',
				data: {
					search: $('#acmRegistrySearch').val() || '',
					type: $('#acmRegistryType').val() || '',
					status: $('#acmRegistryStatus').val() || ''
				},
				success: function(response) {
					var data = typeof response === 'string' ? JSON.parse(response) : response;
					var $tbody = $('#acmRegistryBody').empty();
					var rows = (data.status && data.content && data.content.items) ? data.content.items : [];
					if (!rows.length) {
						$tbody.append($('<tr/>').append(
							$('<td/>', {colspan: 7, 'class': 'acm-registry-empty'}).text($i18n.find('.acm-i18n-no-records').text() || 'No certificates found.')
						));
						return;
					}
					var revokeLabel = $i18n.find('.acm-i18n-revoke').text() || 'Revoke';
					var reinstateLabel = $i18n.find('.acm-i18n-reinstate').text() || 'Reinstate';
					var notifyLabel = $i18n.find('.acm-i18n-notify').text() || 'Send Email';
					var downloadLabel = $i18n.find('.acm-i18n-download').text() || 'Download';
					var verifyLabel = $i18n.find('.acm-i18n-verify').text() || 'Verify';

					rows.forEach(function(item) {
						var $tr = $('<tr/>');
						$tr.append($('<td/>').append($('<code/>').text(item.certificateNumber || item.certificateCode)));
						$tr.append($('<td/>').text(item.typeLabel || item.certificateType));
						$tr.append($('<td/>').text(item.recipientName || ('User #' + item.userId)));
						$tr.append($('<td/>').text(item.dateIssued || ''));
						$tr.append($('<td/>').append(
							$('<span/>', {'class': 'acm-badge-status ' + (item.status === 'revoked' ? 'is-revoked' : 'is-valid')})
								.text(item.statusLabel || item.status)
						));
						$tr.append($('<td/>').text(item.notificationSentAt ? item.notificationSentAt : '—'));

						var $actions = $('<td/>', {'class': 'acm-registry-actions'});
						if (item.downloadUrl) {
							$actions.append($('<a/>', {
								href: item.downloadUrl,
								target: '_blank',
								rel: 'noopener',
								'class': 'acm-chip-action'
							}).text(downloadLabel));
						}
						if (item.verifyUrl) {
							$actions.append($('<a/>', {
								href: item.verifyUrl,
								target: '_blank',
								rel: 'noopener',
								'class': 'acm-chip-action'
							}).text(verifyLabel));
						}
						if (item.status !== 'revoked') {
							$actions.append($('<button/>', {
								type: 'button',
								'class': 'acm-chip-action acm-reg-notify',
								'data-id': item.certificateId
							}).text(notifyLabel));
							$actions.append($('<button/>', {
								type: 'button',
								'class': 'acm-chip-action acm-reg-revoke',
								'data-id': item.certificateId
							}).text(revokeLabel));
						} else {
							$actions.append($('<button/>', {
								type: 'button',
								'class': 'acm-chip-action acm-reg-reinstate',
								'data-id': item.certificateId
							}).text(reinstateLabel));
						}
						$tr.append($actions);
						$tbody.append($tr);
					});
				}
			});
		}

		function registryPostAction(url, certId) {
			var csrfToken = $('#certificateSettingsForm input[name="csrfToken"]').val();
			$.ajax({
				url: url,
				type: 'POST',
				data: { certificateId: certId, csrfToken: csrfToken },
				success: function(response) {
					var data = typeof response === 'string' ? JSON.parse(response) : response;
					renderAlert($('#acmRegistryStatusMsg'), data.status ? 'success' : 'error', (data.content && data.content.message) ? data.content.message : (data.content || 'Done'));
					loadRegistry();
				},
				error: function() {
					renderAlert($('#acmRegistryStatusMsg'), 'error', 'Action failed');
				}
			});
		}

		$(document).on('click', '.acm-reg-revoke', function() {
			registryPostAction($urls.attr('data-revoke-url'), $(this).data('id'));
		});
		$(document).on('click', '.acm-reg-reinstate', function() {
			registryPostAction($urls.attr('data-reinstate-url'), $(this).data('id'));
		});
		$(document).on('click', '.acm-reg-notify', function() {
			registryPostAction($urls.attr('data-notify-url'), $(this).data('id'));
		});
		$('#acmRegistryRefreshBtn').on('click', loadRegistry);
		$('#acmRegistryType, #acmRegistryStatus').on('change', loadRegistry);
		$('#acmRegistrySearch').on('input', debounce(loadRegistry, 250));
		$('#acmExportCsvBtn').on('click', function() {
			var base = $urls.attr('data-export-url');
			if (!base) {
				return;
			}
			var sep = base.indexOf('?') !== -1 ? '&' : '?';
			var qs = $.param({
				search: $('#acmRegistrySearch').val() || '',
				type: $('#acmRegistryType').val() || '',
				status: $('#acmRegistryStatus').val() || ''
			});
			$(this).attr('href', base + sep + qs);
		});
		$('#acm-tab-tools').on('click', loadRegistry);
		if ($('#acmRegistryBody').length) {
			loadRegistry();
		}
	}

	$(function() {
		if ($('#acm-settings-shell').length) {
			initFormControls();
			initToolsControls();
		}
		if ($('.acm-designer-root').length) {
			ACMCertificateDesigner.init();
		}
	});
})(jQuery);
