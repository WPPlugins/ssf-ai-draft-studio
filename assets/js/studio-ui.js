(function () {
	'use strict';

	if (typeof window.ssfaidsStudioData === 'undefined') {
		return;
	}

	const cfg = window.ssfaidsStudioData;

	function setStatus(shell, msg, isError) {
		const el = shell.querySelector('.ssfaids-status-msg, .ssf-ads-status-msg');
		if (!el) {
			return;
		}
		el.textContent = msg || '';
		el.classList.toggle('is-error', Boolean(isError));
	}

	function setDraftNotice(shell, text, linkUrl, linkLabel, isError) {
		const el = shell.querySelector('.ssfaids-draft-notice, .ssf-ads-draft-notice');
		if (!el) {
			return;
		}
		el.innerHTML = '';
		el.classList.toggle('is-error', Boolean(isError));
		if (!text) {
			return;
		}

		const span = document.createElement('span');
		span.textContent = text;
		el.appendChild(span);

		if (linkUrl && linkLabel) {
			const a = document.createElement('a');
			a.href = linkUrl;
			a.textContent = linkLabel;
			el.appendChild(a);
		}
	}

	function countWords(text) {
		const cleaned = (text || '').trim();
		if (!cleaned) {
			return 0;
		}
		return cleaned.split(/\s+/).length;
	}

	function initShell(shell) {
		if (cfg.accentColor && /^#[0-9a-fA-F]{3,6}$/.test(String(cfg.accentColor))) {
			shell.style.setProperty('--ssf-ads-accent', String(cfg.accentColor));
			shell.style.setProperty('--ssfaids-accent', String(cfg.accentColor));
		}

		const toggleBtn = shell.querySelector('.ssfaids-theme-toggle, .ssf-ads-theme-toggle');
		if (toggleBtn) {
			toggleBtn.addEventListener('click', function () {
				const isDarkShell = shell.classList.toggle('ssf-ads-theme--dark');
				shell.classList.toggle('ssf-ads-theme--light', !isDarkShell);
				shell.classList.toggle('ssfaids-theme--dark', isDarkShell);
				shell.classList.toggle('ssfaids-theme--light', !isDarkShell);
				toggleBtn.setAttribute('aria-pressed', isDarkShell ? 'true' : 'false');
			});
		}

		const testConnBtn = shell.querySelector('.ssfaids-test-conn-btn, .ssf-ads-test-conn-btn');
		if (testConnBtn) {
			testConnBtn.addEventListener('click', function () {
				const params = new URLSearchParams();
				params.append('action', 'ssfaids_test_connection');
				params.append('nonce', cfg.nonce);

				testConnBtn.disabled = true;
				setStatus(shell, cfg.i18n.testingConn || 'Testing...', false);

				fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
					},
					body: params.toString()
				})
					.then(function (res) {
						return res.json();
					})
					.then(function (data) {
						if (!data || !data.success || !data.data) {
							const msg = (data && data.data && data.data.message) ? data.data.message : cfg.i18n.error;
							setStatus(shell, msg, true);
							return;
						}
						setStatus(shell, data.data.message || '', false);
					})
					.catch(function () {
						setStatus(shell, cfg.i18n.error, true);
					})
					.finally(function () {
						testConnBtn.disabled = false;
					});
			});
		}

		const form = shell.querySelector('.ssfaids-generator-form, .ssf-ads-generator-form');
		if (!form) {
			return;
		}

		const modeInput = form.querySelector('input[name="mode"]');
		const pills = form.querySelectorAll('.ssfaids-pill[data-mode], .ssf-ads-pill[data-mode]');
		const presetChips = form.querySelectorAll('.ssfaids-preset-chip, .ssf-ads-preset-chip');
		const topicField = form.querySelector('[name="topic"]');
		const toneField = form.querySelector('[name="tone"]');
		const lengthField = form.querySelector('[name="length"]');
		const langField = form.querySelector('[name="language"]');
		const submitBtn = form.querySelector('.ssfaids-generate-btn, .ssf-ads-generate-btn');

		const canvasBody = shell.querySelector('.ssfaids-canvas-body, .ssf-ads-canvas-body');
		const wordCountEl = shell.querySelector('.ssfaids-word-count, .ssf-ads-word-count');
		const seoTitleInput = shell.querySelector('.ssfaids-seo-title-input, .ssf-ads-seo-title-input');
		const seoMetaInput = shell.querySelector('.ssfaids-seo-meta-input, .ssf-ads-seo-meta-input');
		const postTypeSelect = shell.querySelector('.ssfaids-post-type-select, .ssf-ads-post-type-select');
		const copyBtn = shell.querySelector('.ssfaids-copy-btn, .ssf-ads-copy-btn');
		const clearBtn = shell.querySelector('.ssfaids-clear-btn, .ssf-ads-clear-btn');
		const saveDraftBtn = shell.querySelector('.ssfaids-save-draft-btn, .ssf-ads-save-draft-btn');
		const historyItems = shell.querySelectorAll('.ssfaids-history-item, .ssf-ads-history-item');

		function setActiveMode(modeVal) {
			pills.forEach(function (p) {
				p.classList.toggle('is-active', p.getAttribute('data-mode') === modeVal);
			});
			if (modeInput) {
				modeInput.value = modeVal || 'blog_post';
			}
		}

		function handleModePillClick(event) {
			const modeVal = event.currentTarget.getAttribute('data-mode') || 'blog_post';
			setActiveMode(modeVal);
		}

		pills.forEach(function (pill) {
			pill.addEventListener('click', handleModePillClick);
		});

		presetChips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				const pMode = chip.getAttribute('data-mode');
				const pTone = chip.getAttribute('data-tone');
				const pLength = chip.getAttribute('data-length');
				const pPrompt = chip.getAttribute('data-prompt');

				if (pMode) {
					setActiveMode(pMode);
				}
				if (pTone && toneField) {
					toneField.value = pTone;
				}
				if (pLength && lengthField) {
					lengthField.value = pLength;
				}
				if (pPrompt && topicField) {
					topicField.value = pPrompt;
					topicField.focus();
				}
			});
		});

		function restoreHistoryItem(item) {
			const hTopic = item.getAttribute('data-topic') || '';
			const hMode = item.getAttribute('data-mode') || 'blog_post';
			const hTitle = item.getAttribute('data-title') || hTopic;
			const hMeta = item.getAttribute('data-meta') || '';
			const hContent = item.getAttribute('data-content') || '';

			if (!hContent) {
				return;
			}

			setActiveMode(hMode);
			if (topicField) {
				topicField.value = hTopic;
			}
			if (seoTitleInput) {
				seoTitleInput.value = hTitle;
			}
			if (seoMetaInput) {
				seoMetaInput.value = hMeta;
			}
			if (canvasBody) {
				canvasBody.setAttribute('data-has-content', '1');
				canvasBody.innerHTML = hContent;
				if (wordCountEl) {
					wordCountEl.textContent = countWords(canvasBody.innerText) + ' words';
				}
			}
			setStatus(shell, cfg.i18n.historyRestored || '', false);
			setDraftNotice(shell, '', '', '', false);
		}

		function handleHistoryItemClick(event) {
			restoreHistoryItem(event.currentTarget);
		}

		function handleHistoryItemKeydown(event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				restoreHistoryItem(event.currentTarget);
			}
		}

		historyItems.forEach(function (item) {
			item.addEventListener('click', handleHistoryItemClick);
			item.addEventListener('keydown', handleHistoryItemKeydown);
		});

		if (canvasBody) {
			canvasBody.addEventListener('input', function () {
				const text = canvasBody.innerText.trim();
				canvasBody.setAttribute('data-has-content', text ? '1' : '0');
				if (wordCountEl) {
					wordCountEl.textContent = countWords(text) + ' words';
				}
			});
		}

		if (copyBtn && canvasBody) {
			copyBtn.addEventListener('click', function () {
				const hasContent = canvasBody.getAttribute('data-has-content') === '1';
				const html = hasContent ? canvasBody.innerHTML.trim() : '';
				if (!html) {
					return;
				}
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(html).then(function () {
						setStatus(shell, cfg.i18n.copied, false);
					}).catch(function () {
						setStatus(shell, cfg.i18n.copied, false);
					});
				}
			});
		}

		if (clearBtn && canvasBody) {
			clearBtn.addEventListener('click', function () {
				const placeholder = (cfg.i18n && cfg.i18n.cleared) ? cfg.i18n.cleared : '';
				canvasBody.setAttribute('data-has-content', '0');
				canvasBody.innerHTML = '<div class="ssf-ads-empty-state ssfaids-empty-state"><p>' + placeholder.replace(/<[^>]*>/g, '') + '</p></div>';
				if (seoTitleInput) {
					seoTitleInput.value = '';
				}
				if (seoMetaInput) {
					seoMetaInput.value = '';
				}
				if (wordCountEl) {
					wordCountEl.textContent = '0 words';
				}
				setStatus(shell, '', false);
				setDraftNotice(shell, '', '', '', false);
			});
		}

		if (saveDraftBtn && canvasBody) {
			saveDraftBtn.addEventListener('click', function () {
				const hasContent = canvasBody.getAttribute('data-has-content') === '1';
				const html = canvasBody.innerHTML.trim();
				const plainText = canvasBody.innerText.trim();

				if (!hasContent || !plainText) {
					setDraftNotice(shell, cfg.i18n.nothingToSave || cfg.i18n.error, '', '', true);
					return;
				}

				const titleVal = (seoTitleInput && seoTitleInput.value.trim()) ? seoTitleInput.value.trim() : (topicField ? topicField.value.trim() : '');
				const metaVal = seoMetaInput ? seoMetaInput.value.trim() : '';
				const postTypeVal = postTypeSelect ? postTypeSelect.value : 'post';

				const params = new URLSearchParams();
				params.append('action', 'ssfaids_save_draft_post');
				params.append('nonce', cfg.nonce);
				params.append('post_type', postTypeVal);
				params.append('title', titleVal);
				params.append('meta_description', metaVal);
				params.append('content', html);

				saveDraftBtn.disabled = true;
				setDraftNotice(shell, cfg.i18n.savingDraft || '', '', '', false);

				fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
					},
					body: params.toString()
				})
					.then(function (res) {
						return res.json();
					})
					.then(function (data) {
						if (!data || !data.success || !data.data) {
							const msg = (data && data.data && data.data.message) ? data.data.message : cfg.i18n.error;
							setDraftNotice(shell, msg, '', '', true);
							return;
						}
						const label = (cfg.i18n.draftSaved || 'Draft saved:') + ' #' + data.data.post_id + ' [' + (data.data.post_type || 'post') + '] (' + (data.data.title || '') + ')';
						setDraftNotice(shell, label, data.data.edit_url || '', cfg.i18n.editDraft || 'Edit Draft', false);
					})
					.catch(function () {
						setDraftNotice(shell, cfg.i18n.error, '', '', true);
					})
					.finally(function () {
						saveDraftBtn.disabled = false;
					});
			});
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();

			const action = cfg.context === 'frontend' ? 'ssfaids_frontend_generate' : 'ssfaids_generate_content';

			const params = new URLSearchParams();
			params.append('action', action);
			params.append('nonce', cfg.nonce);
			params.append('topic', topicField ? topicField.value : '');
			params.append('mode', modeInput ? modeInput.value : 'blog_post');
			params.append('tone', toneField ? toneField.value : 'Professional');
			params.append('length', lengthField ? lengthField.value : 'medium');
			params.append('language', langField ? langField.value : 'English');

			if (submitBtn) {
				submitBtn.disabled = true;
			}
			setStatus(shell, cfg.i18n.generating, false);
			setDraftNotice(shell, '', '', '', false);

			fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				body: params.toString()
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (data) {
					if (!data || !data.success || !data.data) {
						const errMsg = (data && data.data && data.data.message) ? data.data.message : cfg.i18n.error;
						setStatus(shell, errMsg, true);
						return;
					}
					if (seoTitleInput) {
						seoTitleInput.value = data.data.title || '';
					}
					if (seoMetaInput) {
						seoMetaInput.value = data.data.meta_description || '';
					}
					if (canvasBody) {
						canvasBody.setAttribute('data-has-content', '1');
						canvasBody.innerHTML = data.data.content || '';
					}
					if (wordCountEl) {
						const wc = parseInt(data.data.word_count || 0, 10);
						wordCountEl.textContent = wc + ' words';
					}
					if (data.data.truncated) {
						setStatus(shell, cfg.i18n.truncatedWarn || '', true);
					} else {
						setStatus(shell, '', false);
					}
				})
				.catch(function () {
					setStatus(shell, cfg.i18n.error, true);
				})
				.finally(function () {
					if (submitBtn) {
						submitBtn.disabled = false;
					}
				});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		const shells = document.querySelectorAll('.ssfaids-studio-shell, .ssf-ads-studio-shell');
		shells.forEach(initShell);
	});
})();