{**
 * plugins/generic/academicCertificate/templates/certificateSettings.tpl
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * Modern studio settings UI for Academic Certificate Manager (OJS 3.5 LTS)
 *}
{if !$isStandaloneStudio}
	<link rel="stylesheet" href="{$pluginUrl|escape}/css/certificateDesigner.css" />
	<script src="{$pluginUrl|escape}/js/certificateDesigner.js"></script>
{/if}
<input type="hidden" id="acmDefaultBgUrl" value="{$defaultBackgroundPreviewUrl|escape}" />
<div id="acmSettingsUrls"
	data-batch-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="generateBatch" escape=false}"
	data-acceptance-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="issueAcceptance" escape=false}"
	hidden></div>
<div id="acmSettingsI18n" hidden>
	<span class="acm-i18n-apply">{translate key="plugins.generic.academicCertificate.settings.applyPreset"}</span>
	<span class="acm-i18n-applied">{translate key="plugins.generic.academicCertificate.settings.presetApplied"}</span>
	<span class="acm-i18n-toast">{translate key="plugins.generic.academicCertificate.settings.presetAppliedToast"}</span>
	<span class="acm-i18n-batch-empty">{translate key="plugins.generic.academicCertificate.batch.noSelection"}</span>
	<span class="acm-i18n-batch-error">{translate key="plugins.generic.academicCertificate.batch.error"}</span>
	<span class="acm-i18n-invalid-sub">{translate key="plugins.generic.academicCertificate.error.invalidSubmissionId"}</span>
	<span class="acm-i18n-acceptance-ok">{translate key="plugins.generic.academicCertificate.issueAcceptance.success"}</span>
	<span class="acm-i18n-acceptance-error">{translate key="plugins.generic.academicCertificate.issueAcceptance.error"}</span>
</div>

<div id="acm-settings-shell" data-standalone="{if $isStandaloneStudio}true{else}false{/if}">
	{* Studio Hero Header *}
	<header class="acm-studio-header">
		<div class="acm-studio-brand">
			<div class="acm-studio-icon" aria-hidden="true">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<circle cx="12" cy="8" r="6" />
					<path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
				</svg>
			</div>
			<div>
				<h2 class="acm-studio-heading">{translate key="plugins.generic.academicCertificate.settings.description"}</h2>
				<p class="acm-studio-subtitle">{translate key="plugins.generic.academicCertificate.settings.landscapeA4Hint"}</p>
			</div>
		</div>
		<div class="acm-studio-header-actions">
			<span class="acm-active-preset-pill">
				<span class="acm-active-preset-dot" aria-hidden="true"></span>
				<span class="acm-active-preset-name">
					{if $templatePreset == 'custom'}
						{translate key="plugins.generic.academicCertificate.preset.custom.name"}
					{else}
						{assign var=activePresetObj value=$templatePresets[$templatePreset]}
						{if $activePresetObj}
							{translate key=$activePresetObj.nameKey}
						{else}
							{$templatePreset|escape}
						{/if}
					{/if}
				</span>
			</span>
			<a href="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="preview"}" target="_blank" rel="noopener" class="acm-btn acm-btn-secondary">
				<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
					<circle cx="12" cy="12" r="3" />
				</svg>
				{translate key="plugins.generic.academicCertificate.settings.previewCertificate"}
			</a>
		</div>
	</header>

	{* Primary Studio Navigation Tabs *}
	<div class="acm-studio-nav-wrap">
		{capture assign=acmDisplayName}{translate key="plugins.generic.academicCertificate.displayName"}{/capture}
		<div class="acm-studio-tablist" focusgroup="tablist nomemory" role="tablist" aria-label="{$acmDisplayName|escape}">
			<button type="button" id="acm-tab-templates" class="acm-studio-tab" role="tab" data-studio-tab="templates" aria-selected="true" focusgroupstart>
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<rect width="7" height="7" x="3" y="3" rx="1" />
					<rect width="7" height="7" x="14" y="3" rx="1" />
					<rect width="7" height="7" x="14" y="14" rx="1" />
					<rect width="7" height="7" x="3" y="14" rx="1" />
				</svg>
				<span>{translate key="plugins.generic.academicCertificate.settings.tabTemplates"}</span>
			</button>
			<button type="button" id="acm-tab-designer" class="acm-studio-tab" role="tab" data-studio-tab="designer" aria-selected="false" tabindex="-1">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M12 20h9" />
					<path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" />
				</svg>
				<span>{translate key="plugins.generic.academicCertificate.settings.tabDesigner"}</span>
			</button>
			<button type="button" id="acm-tab-appearance" class="acm-studio-tab" role="tab" data-studio-tab="appearance" aria-selected="false" tabindex="-1">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
					<circle cx="12" cy="12" r="3" />
				</svg>
				<span>{translate key="plugins.generic.academicCertificate.settings.tabAppearance"}</span>
			</button>
			<button type="button" id="acm-tab-tools" class="acm-studio-tab" role="tab" data-studio-tab="tools" aria-selected="false" tabindex="-1">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<path d="M3 3v18h18" />
					<path d="m19 9-5 5-4-4-3 3" />
				</svg>
				<span>{translate key="plugins.generic.academicCertificate.settings.tabTools"}</span>
			</button>
		</div>
	</div>

	{if $studioSaved}
		<div class="acm-page-banner is-success" role="status">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="M20 6 9 17l-5-5" />
			</svg>
			<span>{translate key="plugins.generic.academicCertificate.studio.savedSuccess"}</span>
		</div>
	{elseif $studioValidationError}
		<div class="acm-page-banner is-error" role="alert">
			<span>{translate key="plugins.generic.academicCertificate.studio.validationError"}</span>
		</div>
	{/if}

	<div id="acmStudioToast" class="acm-toast" role="status" aria-live="polite" hidden>
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
			<path d="M20 6 9 17l-5-5" />
		</svg>
		<span class="acm-toast-text"></span>
	</div>

	<form class="pkp_form" id="certificateSettingsForm" method="post" action="{if $isStandaloneStudio && $studioFormAction}{$studioFormAction|escape}{else}{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="settings" save=true}{/if}" enctype="multipart/form-data">
		{csrf}
		{if !$isStandaloneStudio}
			{include file="controllers/notification/inPlaceNotification.tpl" notificationId="certificateSettingsFormNotification"}
		{/if}

		<input type="hidden" name="templatePreset" id="templatePreset" value="{$templatePreset|escape}" />
		<div id="acmPresetsData" data-presets="{$templatePresetsJson|escape}" hidden></div>

		{* PANEL 1: Premade Certificate Templates Gallery *}
		<div class="acm-studio-panel" role="tabpanel" aria-labelledby="acm-tab-templates" data-studio-panel="templates" tabindex="0">
			<div class="acm-panel-inner">
				<section class="acm-card" id="certificatePresets">
					<div class="acm-card-header">
						<div>
							<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.settings.presetsTitle"}</h3>
							<p class="acm-card-desc">{translate key="plugins.generic.academicCertificate.settings.presetsDescription"}</p>
						</div>
						<label class="acm-switch-label" for="acmApplyPresetTexts">
							<input type="checkbox" id="acmApplyPresetTexts" checked="checked" />
							<span>{translate key="plugins.generic.academicCertificate.settings.applyPresetTexts"}</span>
						</label>
					</div>

					<div class="acm-preset-grid">
						{foreach from=$templatePresets key=presetId item=preset}
							<article class="acm-preset-card{if $templatePreset == $presetId} is-selected{/if}" data-preset="{$presetId|escape}">
								<div class="acm-preset-preview-stage" aria-hidden="true">
									<span class="acm-preset-selected-badge">
										<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
											<path d="M20 6 9 17l-5-5" />
										</svg>
										{translate key="plugins.generic.academicCertificate.settings.activeTemplate"}
									</span>

									{if $presetId == 'classic'}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#ffffff" stroke="#1b365d" stroke-width="4" />
											<rect x="8" y="8" width="164" height="112" fill="none" stroke="#c59b27" stroke-width="1.4" />
											<path d="M13 22V13h9M167 22V13h-9M13 106v9h9M167 106v9h-9" fill="none" stroke="#c59b27" stroke-width="2" />
											<text x="90" y="34" text-anchor="middle" fill="#1b365d" font-family="Georgia, serif" font-size="11" font-weight="bold" letter-spacing="1">CERTIFICATE</text>
											<line x1="62" y1="41" x2="118" y2="41" stroke="#c59b27" stroke-width="1.2" />
											<rect x="42" y="52" width="96" height="4" rx="2" fill="#cbd5e1" />
											<rect x="52" y="61" width="76" height="3.5" rx="1.7" fill="#cbd5e1" />
											<rect x="60" y="69" width="60" height="3.5" rx="1.7" fill="#e2e8f0" />
											<circle cx="90" cy="95" r="9" fill="#fef3c7" stroke="#c59b27" stroke-width="1.5" />
											<line x1="28" y1="100" x2="64" y2="100" stroke="#94a3b8" stroke-width="1.2" />
											<line x1="116" y1="100" x2="152" y2="100" stroke="#94a3b8" stroke-width="1.2" />
											<rect x="150" y="96" width="14" height="14" fill="#e2e8f0" stroke="#475569" stroke-width="1" />
										</svg>
									{elseif $presetId == 'modern'}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#f0fdfa" stroke="#0d9488" stroke-width="2" />
											<rect x="2" y="2" width="12" height="124" fill="#0d9488" />
											<rect x="26" y="22" width="38" height="4" rx="2" fill="#0d9488" />
											<text x="26" y="40" fill="#0f172a" font-family="sans-serif" font-size="10.5" font-weight="bold">CERTIFICATE</text>
											<rect x="26" y="52" width="118" height="4" rx="2" fill="#99f6e4" />
											<rect x="26" y="62" width="98" height="3.5" rx="1.7" fill="#cbd5e1" />
											<rect x="26" y="70" width="78" height="3.5" rx="1.7" fill="#cbd5e1" />
											<line x1="26" y1="100" x2="72" y2="100" stroke="#64748b" stroke-width="1.2" />
											<rect x="148" y="94" width="16" height="16" rx="2" fill="#ccfbf1" stroke="#0d9488" stroke-width="1.2" />
										</svg>
									{elseif $presetId == 'academic'}
										<svg class="acm-preset-svg" viewBox="0 0 92 128" width="92" height="128">
											<rect x="2" y="2" width="88" height="124" rx="2" fill="#ffffff" stroke="#7f1d1d" stroke-width="3.5" />
											<rect x="7" y="7" width="78" height="114" fill="none" stroke="#c59b27" stroke-width="1.2" />
											<circle cx="46" cy="24" r="7" fill="#7f1d1d" />
											<text x="46" y="42" text-anchor="middle" fill="#7f1d1d" font-family="Georgia, serif" font-size="7" font-weight="bold">DIPLOMA</text>
											<line x1="26" y1="47" x2="66" y2="47" stroke="#c59b27" stroke-width="1" />
											<rect x="18" y="56" width="56" height="3.5" rx="1.5" fill="#cbd5e1" />
											<rect x="22" y="64" width="48" height="3" rx="1.5" fill="#cbd5e1" />
											<rect x="26" y="71" width="40" height="3" rx="1.5" fill="#e2e8f0" />
											<circle cx="46" cy="94" r="6" fill="#fef3c7" stroke="#c59b27" stroke-width="1.2" />
											<rect x="38" y="106" width="16" height="10" fill="#e2e8f0" stroke="#7f1d1d" stroke-width="0.8" />
										</svg>
									{elseif $presetId == 'minimal'}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#ffffff" stroke="#1f2937" stroke-width="1.5" />
											<rect x="10" y="10" width="160" height="108" fill="none" stroke="#e5e7eb" stroke-width="1" />
											<text x="90" y="38" text-anchor="middle" fill="#111827" font-family="sans-serif" font-size="9" font-weight="600" letter-spacing="2.2">CERTIFICATE</text>
											<line x1="72" y1="46" x2="108" y2="46" stroke="#111827" stroke-width="1.2" />
											<rect x="44" y="58" width="92" height="3" rx="1.5" fill="#d1d5db" />
											<rect x="54" y="66" width="72" height="3" rx="1.5" fill="#e5e7eb" />
											<line x1="65" y1="98" x2="115" y2="98" stroke="#9ca3af" stroke-width="1" />
											<rect x="148" y="96" width="14" height="14" fill="#f3f4f6" stroke="#4b5563" stroke-width="1" />
										</svg>
									{else}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#ffffff" stroke="#bfdbfe" stroke-width="1.5" />
											<rect x="2" y="2" width="176" height="28" fill="#eff6ff" />
											<rect x="2" y="106" width="176" height="20" fill="#eff6ff" />
											<rect x="2" y="2" width="10" height="124" fill="#1e40af" />
											<text x="24" y="20" fill="#1e40af" font-family="sans-serif" font-size="9.5" font-weight="bold">OFFICIAL CERTIFICATE</text>
											<rect x="24" y="46" width="122" height="4" rx="2" fill="#cbd5e1" />
											<rect x="24" y="56" width="106" height="3.5" rx="1.7" fill="#cbd5e1" />
											<rect x="24" y="65" width="84" height="3.5" rx="1.7" fill="#e2e8f0" />
											<line x1="24" y1="92" x2="72" y2="92" stroke="#94a3b8" stroke-width="1.2" />
											<rect x="148" y="88" width="16" height="16" fill="#dbeafe" stroke="#1e40af" stroke-width="1" />
										</svg>
									{/if}
								</div>

								<div class="acm-preset-body">
									<div class="acm-preset-top-row">
										<h4 class="acm-preset-name">{translate key=$preset.nameKey}</h4>
										<span class="acm-preset-badge">{$preset.badge|escape}</span>
									</div>
									<p class="acm-preset-desc">{translate key=$preset.descriptionKey}</p>
								</div>

								<footer class="acm-preset-footer">
									<button type="button" class="acm-btn acm-btn-primary acm-apply-preset-btn" data-preset="{$presetId|escape}">
										{if $templatePreset == $presetId}
											{translate key="plugins.generic.academicCertificate.settings.presetApplied"}
										{else}
											{translate key="plugins.generic.academicCertificate.settings.applyPreset"}
										{/if}
									</button>
									<a href="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="preview" preset=$presetId}" target="_blank" rel="noopener" class="acm-btn acm-btn-ghost">
										{translate key="plugins.generic.academicCertificate.settings.previewCertificate"}
									</a>
								</footer>
							</article>
						{/foreach}

						{* Custom / Uploaded Background Card *}
						<article class="acm-preset-card{if $templatePreset == 'custom'} is-selected{/if}" data-preset="custom">
							<div class="acm-preset-preview-stage" aria-hidden="true">
								<span class="acm-preset-selected-badge">
									<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
										<path d="M20 6 9 17l-5-5" />
									</svg>
									{translate key="plugins.generic.academicCertificate.settings.activeTemplate"}
								</span>
								<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
									<rect x="4" y="4" width="172" height="120" rx="4" fill="#ffffff" stroke="#94a3b8" stroke-width="2" stroke-dasharray="6 4" />
									<circle cx="90" cy="48" r="16" fill="#f1f5f9" />
									<path d="M90 40v16M84 46l6-6 6 6" fill="none" stroke="#475569" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
									<text x="90" y="82" text-anchor="middle" fill="#475569" font-family="sans-serif" font-size="8.5" font-weight="bold">CUSTOM CANVAS</text>
									<rect x="52" y="92" width="76" height="3.5" rx="1.7" fill="#cbd5e1" />
								</svg>
							</div>
							<div class="acm-preset-body">
								<div class="acm-preset-top-row">
									<h4 class="acm-preset-name">{translate key="plugins.generic.academicCertificate.preset.custom.name"}</h4>
									<span class="acm-preset-badge">Custom / Uploaded BG</span>
								</div>
								<p class="acm-preset-desc">{translate key="plugins.generic.academicCertificate.preset.custom.description"}</p>
							</div>
							<footer class="acm-preset-footer">
								<button type="button" class="acm-btn acm-btn-primary acm-apply-preset-btn" data-preset="custom">
									{if $templatePreset == 'custom'}
										{translate key="plugins.generic.academicCertificate.settings.presetApplied"}
									{else}
										{translate key="plugins.generic.academicCertificate.settings.applyPreset"}
									{/if}
								</button>
							</footer>
						</article>
					</div>
				</section>

				{* Default Background Image Upload Card *}
				<section class="acm-upload-card" id="certificateDefaultBackground">
					{fbvFormSection title="plugins.generic.academicCertificate.settings.backgroundImageDefault" description="plugins.generic.academicCertificate.settings.backgroundImageDefaultDescription"}
						<input type="file" id="backgroundImage" name="backgroundImage" accept="image/jpeg,image/png" class="pkp_form_file certificate-background-upload" />
						<p class="description">{translate key="plugins.generic.academicCertificate.settings.uploadBackgroundHint"}</p>
						{if $backgroundImages.backgroundImage}
							<p class="acm-upload-status">{translate key="plugins.generic.academicCertificate.settings.currentImage"}: {$backgroundImages.backgroundImage.name|escape}</p>
						{/if}
					{/fbvFormSection}
				</section>
			</div>
		</div>

		{* PANEL 2: Visual Layout Designer & Inspector Drawer *}
		<div class="acm-studio-panel" role="tabpanel" aria-labelledby="acm-tab-designer" data-studio-panel="designer" hidden="until-found">
			<div class="acm-panel-inner" id="certificateDesigner">
				{capture assign=acmDesignerLabel}{translate key="plugins.generic.academicCertificate.settings.designerTitle"}{/capture}
				<nav class="acm-cert-tabs" role="tablist" aria-label="{$acmDesignerLabel|escape}">
					{foreach from=$certificateTypesForDesigner key=typeId item=typeCfg name=certTabs}
						<button type="button" class="acm-cert-tab{if $smarty.foreach.certTabs.first} is-active{/if}" data-tab="{$typeId|escape}" role="tab" aria-selected="{if $smarty.foreach.certTabs.first}true{else}false{/if}">
							{$typeCfg.label|escape}
						</button>
					{/foreach}
				</nav>

				{foreach from=$certificateTypesForDesigner key=typeId item=typeCfg name=certPanels}
					<div class="acm-cert-panel{if $smarty.foreach.certPanels.first} is-active{/if}" id="acm-panel-{$typeId|escape}" role="tabpanel">
						<div class="acm-designer-layout acm-designer-root" data-type="{$typeId|escape}" data-bg-field="{$typeCfg.bgField|escape}">
							{* Left: Live Interactive Canvas *}
							<div class="acm-canvas-stage">
								<div class="acm-canvas-toolbar">
									<span class="acm-canvas-badge">
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
											<rect width="18" height="18" x="3" y="3" rx="2" />
											<path d="M3 9h18M9 21V9" />
										</svg>
										{$typeCfg.label|escape}
									</span>
									<span>A4 ({$a4LandscapeWidthMm|escape} × {$a4LandscapeHeightMm|escape} mm)</span>
								</div>

								<div class="acm-canvas-wrap">
									<div class="acm-canvas{if $pageOrientation == 'P'} is-portrait{/if}">
										<div class="acm-preset-overlay" aria-hidden="true"></div>
										<img class="acm-bg-preview" alt="" />
									</div>
								</div>

								<div class="acm-canvas-footer">
									<p class="acm-dimensions">
										{translate key="plugins.generic.academicCertificate.settings.designerDimensions" width=$a4LandscapeWidthMm height=$a4LandscapeHeightMm widthPx=$a4LandscapeWidthPx heightPx=$a4LandscapeHeightPx}
									</p>
									<p class="acm-designer-hint">{translate key="plugins.generic.academicCertificate.settings.designerHint"}</p>
								</div>
							</div>

							{* Right: Inspector Drawer *}
							{capture assign=acmInspectorLabel}{translate key="plugins.generic.academicCertificate.settings.inspectorTitle"}{/capture}
							<aside class="acm-inspector-drawer" aria-label="{$acmInspectorLabel|escape}">
								<div class="acm-inspector-header">
									<h4>{translate key="plugins.generic.academicCertificate.settings.inspectorTitle"}</h4>
								</div>
								<div class="acm-inspector-body">
									<input type="hidden" name="layout{$typeId|capitalize}" id="layout{$typeId|capitalize}" value="{$typeCfg.layoutJson|escape}" />
									{if $backgroundPreviewUrls[$typeCfg.bgField]}
										<input type="hidden" id="acmBgUrl_{$typeCfg.bgField|escape}" value="{$backgroundPreviewUrls[$typeCfg.bgField]|escape}" />
									{/if}

									{fbvFormSection title=$typeCfg.bgLabel description="plugins.generic.academicCertificate.settings.typeBackgroundImageDescription"}
										<input type="file" id="{$typeCfg.bgField|escape}" name="{$typeCfg.bgField|escape}" accept="image/jpeg,image/png" class="pkp_form_file certificate-background-upload acm-bg-upload" />
										{if $backgroundImages[$typeCfg.bgField]}
											<p class="acm-upload-status">{translate key="plugins.generic.academicCertificate.settings.currentImage"}: {$backgroundImages[$typeCfg.bgField].name|escape}</p>
										{/if}
										<div class="acm-inline-actions">
											<a href="#" class="acm-chip-action acm-use-default-bg">{translate key="plugins.generic.academicCertificate.settings.useDefaultBackground"}</a>
										</div>
									{/fbvFormSection}

									{if $typeId == 'reviewer'}
										{assign var=hdrKey value="plugins.generic.academicCertificate.settings.headerText"}
										{assign var=hdrDesc value="plugins.generic.academicCertificate.settings.headerTextDescription"}
										{assign var=bodyKey value="plugins.generic.academicCertificate.settings.bodyTemplate"}
										{assign var=bodyDesc value="plugins.generic.academicCertificate.settings.bodyTemplateDescription"}
										{assign var=footKey value="plugins.generic.academicCertificate.settings.footerText"}
										{assign var=footDesc value="plugins.generic.academicCertificate.settings.footerTextDescription"}
										{assign var=varsKey value="plugins.generic.academicCertificate.settings.availableVariables"}
										{assign var=hdrId value="headerText"}
										{assign var=bodyId value="bodyTemplate"}
										{assign var=footId value="footerText"}
										{assign var=hdrRequired value=true}
										{assign var=bodyRequired value=true}
									{elseif $typeId == 'acceptance'}
										{assign var=hdrKey value="plugins.generic.academicCertificate.settings.acceptanceHeaderText"}
										{assign var=hdrDesc value="plugins.generic.academicCertificate.settings.acceptanceHeaderTextDescription"}
										{assign var=bodyKey value="plugins.generic.academicCertificate.settings.acceptanceBodyTemplate"}
										{assign var=bodyDesc value="plugins.generic.academicCertificate.settings.acceptanceBodyTemplateDescription"}
										{assign var=footKey value="plugins.generic.academicCertificate.settings.acceptanceFooterText"}
										{assign var=footDesc value="plugins.generic.academicCertificate.settings.acceptanceFooterTextDescription"}
										{assign var=varsKey value="plugins.generic.academicCertificate.settings.acceptanceAvailableVariables"}
										{assign var=hdrId value="acceptanceHeaderText"}
										{assign var=bodyId value="acceptanceBodyTemplate"}
										{assign var=footId value="acceptanceFooterText"}
										{assign var=hdrRequired value=false}
										{assign var=bodyRequired value=false}
									{elseif $typeId == 'author'}
										{assign var=hdrKey value="plugins.generic.academicCertificate.settings.authorHeaderText"}
										{assign var=hdrDesc value="plugins.generic.academicCertificate.settings.authorHeaderTextDescription"}
										{assign var=bodyKey value="plugins.generic.academicCertificate.settings.authorBodyTemplate"}
										{assign var=bodyDesc value="plugins.generic.academicCertificate.settings.authorBodyTemplateDescription"}
										{assign var=footKey value="plugins.generic.academicCertificate.settings.authorFooterText"}
										{assign var=footDesc value="plugins.generic.academicCertificate.settings.authorFooterTextDescription"}
										{assign var=varsKey value="plugins.generic.academicCertificate.settings.authorAvailableVariables"}
										{assign var=hdrId value="authorHeaderText"}
										{assign var=bodyId value="authorBodyTemplate"}
										{assign var=footId value="authorFooterText"}
										{assign var=hdrRequired value=false}
										{assign var=bodyRequired value=false}
									{else}
										{assign var=hdrKey value="plugins.generic.academicCertificate.settings.editorHeaderText"}
										{assign var=hdrDesc value="plugins.generic.academicCertificate.settings.editorHeaderTextDescription"}
										{assign var=bodyKey value="plugins.generic.academicCertificate.settings.editorBodyTemplate"}
										{assign var=bodyDesc value="plugins.generic.academicCertificate.settings.editorBodyTemplateDescription"}
										{assign var=footKey value="plugins.generic.academicCertificate.settings.editorFooterText"}
										{assign var=footDesc value="plugins.generic.academicCertificate.settings.editorFooterTextDescription"}
										{assign var=varsKey value="plugins.generic.academicCertificate.settings.availableVariables"}
										{assign var=hdrId value="editorHeaderText"}
										{assign var=bodyId value="editorBodyTemplate"}
										{assign var=footId value="editorFooterText"}
										{assign var=hdrRequired value=false}
										{assign var=bodyRequired value=false}
									{/if}

									{fbvFormSection title=$hdrKey description=$hdrDesc required=$hdrRequired}
										{fbvElement type="text" id=$hdrId value=$typeCfg.headerValue maxlength="255" size=$fbvStyles.size.LARGE}
									{/fbvFormSection}

									{fbvFormSection title=$bodyKey description=$bodyDesc required=$bodyRequired}
										{fbvElement type="textarea" id=$bodyId value=$typeCfg.bodyValue height=$fbvStyles.height.TALL rich=false}
										<div class="acm-inline-actions">
											<button type="button" class="acm-chip-action acm-use-default-template" data-type="{$typeId|escape}" data-target="{$bodyId|escape}">
												{translate key="plugins.generic.academicCertificate.settings.useDefaultTemplate"}
											</button>
										</div>
										<textarea id="defaultBodyTemplate_{$typeId|escape}" style="display:none;">{$typeCfg.defaultBody|escape}</textarea>
									{/fbvFormSection}

									{fbvFormSection title=$footKey description=$footDesc}
										{fbvElement type="textarea" id=$footId value=$typeCfg.footerValue height=$fbvStyles.height.SHORT}
									{/fbvFormSection}

									{fbvFormSection title=$varsKey}
										<p class="description">{translate key="plugins.generic.academicCertificate.settings.insertVariableHint"}</p>
										<ul class="acm-variables-grid">
											{foreach from=$typeCfg.variables item=variable}
												<li>
													<button type="button" class="acm-var-chip" data-var="{$variable|escape}" data-target="{$bodyId|escape}">{$variable|escape}</button>
												</li>
											{/foreach}
										</ul>
									{/fbvFormSection}
								</div>
							</aside>
						</div>
					</div>
				{/foreach}
			</div>
		</div>

		{* PANEL 3: Appearance & Rules *}
		<div class="acm-studio-panel" role="tabpanel" aria-labelledby="acm-tab-appearance" data-studio-panel="appearance" hidden="until-found">
			<div class="acm-panel-inner">
				<div class="acm-bento-grid">
					<section class="acm-card" id="certificateAppearance">
						<div class="acm-card-header">
							<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.settings.appearance"}</h3>
						</div>

						{fbvFormSection title="plugins.generic.academicCertificate.settings.fontFamily"}
							{fbvElement type="select" id="fontFamily" from=$fontOptions selected=$fontFamily translate=false defaultValue="helvetica"}
							<p class="acm-unicode-note">
								{translate key="plugins.generic.academicCertificate.settings.fontUnicodeWarning"}
							</p>
						{/fbvFormSection}

						{fbvFormSection title="plugins.generic.academicCertificate.settings.fontSize"}
							{fbvElement type="text" id="fontSize" value=$fontSize|default:12 size=$fbvStyles.size.SMALL}
						{/fbvFormSection}

						{fbvFormSection title="plugins.generic.academicCertificate.settings.pageOrientation" description="plugins.generic.academicCertificate.settings.pageOrientationDescription"}
							{fbvElement type="select" id="pageOrientation" from=$orientationOptions selected=$pageOrientation translate=false defaultValue="L"}
						{/fbvFormSection}

						{fbvFormSection title="plugins.generic.academicCertificate.settings.textColor" description="plugins.generic.academicCertificate.settings.textColorDescription"}
							<div class="acm-color-row">
									<div class="acm-color-swatch-wrap">
										{capture assign=acmTextColorLabel}{translate key="plugins.generic.academicCertificate.settings.textColor"}{/capture}
										<input type="color" id="colorPicker" aria-label="{$acmTextColorLabel|escape}" />
									<span id="colorPreview" class="acm-color-preview-pill" aria-hidden="true"></span>
								</div>
								<div class="acm-rgb-inputs">
									<label class="acm-rgb-field" for="textColorR">
										<span>R</span>
										{fbvElement type="text" id="textColorR" value=$textColorR|default:0 size=$fbvStyles.size.SMALL inline=true}
									</label>
									<label class="acm-rgb-field" for="textColorG">
										<span>G</span>
										{fbvElement type="text" id="textColorG" value=$textColorG|default:0 size=$fbvStyles.size.SMALL inline=true}
									</label>
									<label class="acm-rgb-field" for="textColorB">
										<span>B</span>
										{fbvElement type="text" id="textColorB" value=$textColorB|default:0 size=$fbvStyles.size.SMALL inline=true}
									</label>
								</div>
							</div>
						{/fbvFormSection}
					</section>

					<div style="display:flex; flex-direction:column; gap:1.125rem; min-inline-size:0;">
						<section class="acm-card acm-checkbox-group" id="certificateTypes">
							<div class="acm-card-header">
								<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.settings.certificateTypes"}</h3>
							</div>
							{fbvFormSection list=true}
								{fbvElement type="checkbox" id="enableReviewerCertificates" value="1" checked=$enableReviewerCertificates|default:true label="plugins.generic.academicCertificate.settings.enableReviewerCertificates"}
								{fbvElement type="checkbox" id="enableAcceptanceCertificates" value="1" checked=$enableAcceptanceCertificates|default:true label="plugins.generic.academicCertificate.settings.enableAcceptanceCertificates"}
								{fbvElement type="checkbox" id="enableAuthorCertificates" value="1" checked=$enableAuthorCertificates|default:true label="plugins.generic.academicCertificate.settings.enableAuthorCertificates"}
								{fbvElement type="checkbox" id="enableEditorCertificates" value="1" checked=$enableEditorCertificates|default:true label="plugins.generic.academicCertificate.settings.enableEditorCertificates"}
								{fbvElement type="checkbox" id="hideReviewerSubmissionTitle" value="1" checked=$hideReviewerSubmissionTitle|default:true label="plugins.generic.academicCertificate.settings.hideReviewerSubmissionTitle"}
							{/fbvFormSection}
						</section>

						<section class="acm-card acm-checkbox-group" id="certificateEligibility">
							<div class="acm-card-header">
								<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.settings.eligibility"}</h3>
							</div>
							{fbvFormSection title="plugins.generic.academicCertificate.settings.certificateNumberPrefix" description="plugins.generic.academicCertificate.settings.certificateNumberPrefixDescription"}
								{fbvElement type="text" id="certificateNumberPrefix" value=$certificateNumberPrefix|default:'ACM' size=$fbvStyles.size.SMALL}
							{/fbvFormSection}

							{fbvFormSection title="plugins.generic.academicCertificate.settings.minimumReviews" description="plugins.generic.academicCertificate.settings.minimumReviewsDescription" required=true}
								{fbvElement type="text" id="minimumReviews" value=$minimumReviews|default:1 size=$fbvStyles.size.SMALL}
							{/fbvFormSection}

							{fbvFormSection title="plugins.generic.academicCertificate.settings.verification" list=true}
								{fbvElement type="checkbox" id="includeQRCode" value="1" checked=$includeQRCode label="plugins.generic.academicCertificate.settings.includeQRCode"}
							{/fbvFormSection}
						</section>
					</div>
				</div>
			</div>
		</div>

		{* Sticky Save/Cancel Bar for the Form Tabs *}
		<div class="acm-form-footer">
			<a href="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="preview"}" target="_blank" rel="noopener" class="acm-btn acm-btn-secondary">
				{translate key="plugins.generic.academicCertificate.settings.previewCertificate"}
			</a>
			{if $isStandaloneStudio}
				{fbvFormButtons submitText="common.save" hideCancel=true}
			{else}
				{fbvFormButtons}
			{/if}
		</div>
	</form>

	{* PANEL 4: Tools & Statistics (outside #certificateSettingsForm to avoid nested <form>) *}
	<div class="acm-studio-panel" role="tabpanel" aria-labelledby="acm-tab-tools" data-studio-panel="tools" hidden="until-found">
		<div class="acm-panel-inner">
			<section class="acm-card">
				<div class="acm-card-header">
					<div>
						<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.statistics.title"}</h3>
						<p class="acm-card-desc">{translate key="plugins.generic.academicCertificate.statistics.description"}</p>
					</div>
				</div>

				<div class="acm-kpi-grid">
					<div class="acm-kpi-card">
						<div class="acm-kpi-icon is-blue" aria-hidden="true">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
								<path d="M14 2v6h6" />
							</svg>
						</div>
						<div>
							<p class="acm-kpi-value">{$totalCertificates|default:0|escape}</p>
							<p class="acm-kpi-label">{translate key="plugins.generic.academicCertificate.statistics.totalCertificates"}</p>
						</div>
					</div>
					<div class="acm-kpi-card">
						<div class="acm-kpi-icon is-emerald" aria-hidden="true">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
								<polyline points="7 10 12 15 17 10" />
								<line x1="12" x2="12" y1="15" y2="3" />
							</svg>
						</div>
						<div>
							<p class="acm-kpi-value">{$totalDownloads|default:0|escape}</p>
							<p class="acm-kpi-label">{translate key="plugins.generic.academicCertificate.statistics.totalDownloads"}</p>
						</div>
					</div>
					<div class="acm-kpi-card">
						<div class="acm-kpi-icon is-amber" aria-hidden="true">
							<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
								<circle cx="9" cy="7" r="4" />
								<path d="M22 21v-2a4 4 0 0 0-3-3.87" />
								<path d="M16 3.13a4 4 0 0 1 0 7.75" />
							</svg>
						</div>
						<div>
							<p class="acm-kpi-value">{$uniqueReviewers|default:0|escape}</p>
							<p class="acm-kpi-label">{translate key="plugins.generic.academicCertificate.statistics.uniqueReviewers"}</p>
						</div>
					</div>
				</div>
			</section>

			<div class="acm-tools-grid">
				{* Batch Certificate Generation *}
				<section class="acm-card">
					<div class="acm-card-header">
						<div>
							<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.batch.title"}</h3>
							<p class="acm-card-desc">{translate key="plugins.generic.academicCertificate.batch.description"}</p>
						</div>
					</div>

					<form id="batchGenerateForm">
						<label for="batchReviewers" style="display:block; font-size:0.8125rem; font-weight:600; margin-bottom:0.4rem;">
							{translate key="plugins.generic.academicCertificate.batch.selectReviewers"}
						</label>
						<select id="batchReviewers" name="reviewerIds[]" multiple size="8" class="acm-select-multi">
							{if $eligibleReviewers}
								{foreach from=$eligibleReviewers item=reviewer}
									<option value="{$reviewer.id|escape}">{$reviewer.name|escape} ({$reviewer.completedReviews|escape} {translate key="plugins.generic.academicCertificate.batch.completedReviews"})</option>
								{/foreach}
							{else}
								<option disabled>{translate key="plugins.generic.academicCertificate.batch.noEligibleReviewers"}</option>
							{/if}
						</select>
						<p class="description" style="margin:0.4rem 0 0.85rem;">{translate key="plugins.generic.academicCertificate.batch.selectMultipleHint"}</p>

						<div class="acm-inline-actions">
							<button type="button" id="generateBatchBtn" class="acm-btn acm-btn-primary">
								{translate key="plugins.generic.academicCertificate.batch.generate"}
							</button>
							<span id="batchProgress" class="acm-progress-inline" style="display: none;">
								<span class="pkp_spinner"></span> {translate key="plugins.generic.academicCertificate.batch.generating"}
							</span>
						</div>
					</form>

					<div id="batchResult" role="status" aria-live="polite" style="display: none;"></div>
				</section>

				{* Manual Acceptance Certificate Issuance *}
				<section class="acm-card">
					<div class="acm-card-header">
						<div>
							<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.issueAcceptance.title"}</h3>
							<p class="acm-card-desc">{translate key="plugins.generic.academicCertificate.issueAcceptance.description"}</p>
						</div>
					</div>

					<label for="issueAcceptanceSubmissionId" style="display:block; font-size:0.8125rem; font-weight:600;">
						{translate key="plugins.generic.academicCertificate.issueAcceptance.submissionId"}
					</label>
					<div class="acm-inline-input-row">
						<input type="number" id="issueAcceptanceSubmissionId" min="1" class="acm-number-input" />
						<button type="button" id="issueAcceptanceBtn" class="acm-btn acm-btn-primary">
							{translate key="plugins.generic.academicCertificate.issueAcceptance.issue"}
						</button>
						<span id="issueAcceptanceProgress" class="acm-progress-inline" style="display: none;">
							<span class="pkp_spinner"></span> {translate key="plugins.generic.academicCertificate.issueAcceptance.issuing"}
						</span>
					</div>

					<div id="issueAcceptanceResult" role="status" aria-live="polite" style="display: none;"></div>
				</section>
			</div>
		</div>
	</div>
</div>
