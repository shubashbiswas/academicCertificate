{**
 * plugins/generic/academicCertificate/templates/certificateSettings.tpl
 *
 * Copyright (c) 2024-2026
 * Distributed under the GNU GPL v3.
 *
 * Modern studio settings UI for Academic Certificate Manager (OJS 3.5 LTS)
 *}
{if !$isStandaloneStudio}
	<link rel="stylesheet" href="{$pluginUrl|escape}/css/acm-tailwind.css" />
	<link rel="stylesheet" href="{$pluginUrl|escape}/css/certificateDesigner.css" />
	<script src="{$pluginUrl|escape}/js/certificateDesigner.js"></script>
{/if}
<input type="hidden" id="acmDefaultBgUrl" value="{$defaultBackgroundPreviewUrl|escape}" />
<input type="hidden" id="acmSignatureUrl" value="{$signaturePreviewUrl|escape}" />
<input type="hidden" id="acmSealUrl" value="{$sealPreviewUrl|escape}" />
<div id="acmSettingsUrls"
	data-batch-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="generateBatch" escape=false}"
	data-acceptance-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="issueAcceptance" escape=false}"
	data-editor-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="issueEditor" escape=false}"
	data-list-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="listCertificates" escape=false}"
	data-revoke-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="revokeCertificate" escape=false}"
	data-reinstate-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="reinstateCertificate" escape=false}"
	data-notify-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="sendNotification" escape=false}"
	data-export-url="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="exportCertificatesCsv" escape=false}"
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
	<span class="acm-i18n-editor-ok">{translate key="plugins.generic.academicCertificate.issueEditor.success"}</span>
	<span class="acm-i18n-editor-error">{translate key="plugins.generic.academicCertificate.issueEditor.error"}</span>
	<span class="acm-i18n-editor-empty">{translate key="plugins.generic.academicCertificate.issueEditor.noSelection"}</span>
	<span class="acm-i18n-revoke">{translate key="plugins.generic.academicCertificate.registry.revoke"}</span>
	<span class="acm-i18n-reinstate">{translate key="plugins.generic.academicCertificate.registry.reinstate"}</span>
	<span class="acm-i18n-notify">{translate key="plugins.generic.academicCertificate.registry.sendEmail"}</span>
	<span class="acm-i18n-download">{translate key="plugins.generic.academicCertificate.downloadCertificate"}</span>
	<span class="acm-i18n-verify">{translate key="plugins.generic.academicCertificate.myCertificates.verifyLink"}</span>
	<span class="acm-i18n-no-records">{translate key="plugins.generic.academicCertificate.registry.empty"}</span>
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
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#fdfbf5" stroke="#182e52" stroke-width="4" />
											<rect x="7.5" y="7.5" width="165" height="113" fill="none" stroke="#b88e38" stroke-width="1.2" />
											<rect x="10.5" y="10.5" width="159" height="107" fill="none" stroke="#182e52" stroke-width="0.6" />
											<path d="M14 23V14h9M166 23V14h-9M14 105v9h9M166 105v9h-9" fill="none" stroke="#b88e38" stroke-width="1.8" />
											<polygon points="14,12 16,14 14,16 12,14" fill="#b88e38" />
											<polygon points="166,12 168,14 166,16 164,14" fill="#b88e38" />
											<polygon points="14,112 16,114 14,116 12,114" fill="#b88e38" />
											<polygon points="166,112 168,114 166,116 164,114" fill="#b88e38" />
											<text x="90" y="33" text-anchor="middle" fill="#182e52" font-family="Georgia, serif" font-size="10.5" font-weight="bold" letter-spacing="1.2">CERTIFICATE</text>
											<line x1="52" y1="39" x2="85" y2="39" stroke="#b88e38" stroke-width="1.1" />
											<polygon points="90,36.5 92.5,39 90,41.5 87.5,39" fill="#b88e38" />
											<line x1="95" y1="39" x2="128" y2="39" stroke="#b88e38" stroke-width="1.1" />
											<rect x="44" y="49" width="92" height="4.5" rx="2" fill="#94a3b8" />
											<rect x="52" y="59" width="76" height="3.2" rx="1.6" fill="#cbd5e1" />
											<rect x="60" y="67" width="60" height="3.2" rx="1.6" fill="#cbd5e1" />
											<line x1="25" y1="98" x2="62" y2="98" stroke="#182e52" stroke-width="1" />
											<line x1="104" y1="98" x2="141" y2="98" stroke="#182e52" stroke-width="1" />
											<circle cx="83" cy="96" r="9.5" fill="#b88e38" />
											<circle cx="83" cy="96" r="6.5" fill="#182e52" stroke="#fdfbf5" stroke-width="0.9" />
											<rect x="148" y="93" width="16" height="16" fill="#f1f5f9" stroke="#182e52" stroke-width="1" />
										</svg>
									{elseif $presetId == 'modern'}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#ffffff" stroke="#14b8a6" stroke-width="1.4" />
											<polygon points="104,2 178,2 178,56" fill="#f0fdfa" />
											<rect x="2" y="2" width="10" height="124" fill="#0f766e" />
											<rect x="12" y="2" width="3.5" height="124" fill="#14b8a6" />
											<rect x="24" y="18" width="22" height="2.6" rx="1.3" fill="#14b8a6" />
											<text x="24" y="34" fill="#0f766e" font-family="sans-serif" font-size="10" font-weight="bold" letter-spacing="0.6">CERTIFICATE</text>
											<line x1="24" y1="40" x2="142" y2="40" stroke="#0f766e" stroke-width="1.3" />
											<rect x="24" y="51" width="110" height="4.5" rx="2" fill="#99f6e4" />
											<rect x="24" y="61" width="96" height="3.2" rx="1.6" fill="#cbd5e1" />
											<rect x="24" y="69" width="76" height="3.2" rx="1.6" fill="#e2e8f0" />
											<line x1="24" y1="98" x2="78" y2="98" stroke="#94a3b8" stroke-width="1" />
											<rect x="148" y="93" width="16" height="16" rx="2" fill="#f0fdfa" stroke="#0f766e" stroke-width="1.2" />
										</svg>
									{elseif $presetId == 'academic'}
										<svg class="acm-preset-svg" viewBox="0 0 92 128" width="92" height="128">
											<rect x="2" y="2" width="88" height="124" rx="2" fill="#fcf9f2" stroke="#7f1d1d" stroke-width="3.2" />
											<rect x="6.5" y="6.5" width="79" height="115" fill="none" stroke="#b48a30" stroke-width="1.1" />
											<rect x="9" y="9" width="74" height="110" fill="none" stroke="#7f1d1d" stroke-width="0.5" />
											<circle cx="46" cy="21" r="6.5" fill="#7f1d1d" />
											<circle cx="46" cy="21" r="4" fill="#b48a30" stroke="#fcf9f2" stroke-width="0.7" />
											<text x="46" y="36" text-anchor="middle" fill="#7f1d1d" font-family="Georgia, serif" font-size="6.8" font-weight="bold" letter-spacing="0.5">DIPLOMA</text>
											<line x1="20" y1="41" x2="43" y2="41" stroke="#b48a30" stroke-width="0.9" />
											<polygon points="46,39 48,41 46,43 44,41" fill="#b48a30" />
											<line x1="49" y1="41" x2="72" y2="41" stroke="#b48a30" stroke-width="0.9" />
											<rect x="18" y="51" width="56" height="3.8" rx="1.5" fill="#94a3b8" />
											<rect x="22" y="59" width="48" height="3" rx="1.5" fill="#cbd5e1" />
											<rect x="26" y="66" width="40" height="3" rx="1.5" fill="#cbd5e1" />
											<line x1="16" y1="96" x2="34" y2="96" stroke="#7f1d1d" stroke-width="0.8" />
											<line x1="50" y1="96" x2="68" y2="96" stroke="#7f1d1d" stroke-width="0.8" />
											<circle cx="42" cy="95" r="6.2" fill="#b48a30" />
											<circle cx="42" cy="95" r="3.8" fill="#7f1d1d" stroke="#fcf9f2" stroke-width="0.6" />
											<rect x="69" y="102" width="12" height="12" fill="#f1f5f9" stroke="#7f1d1d" stroke-width="0.8" />
										</svg>
									{elseif $presetId == 'minimal'}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="1" fill="#ffffff" stroke="#e4e4e7" stroke-width="1" />
											<rect x="9" y="9" width="162" height="110" fill="none" stroke="#18181b" stroke-width="1.1" />
											<rect x="12" y="12" width="156" height="104" fill="none" stroke="#a1a1aa" stroke-width="0.6" />
											<path d="M5 12V5h7M175 12V5h-7M5 116v7h7M175 116v7h-7" fill="none" stroke="#18181b" stroke-width="1.3" />
											<text x="90" y="34" text-anchor="middle" fill="#18181b" font-family="sans-serif" font-size="8.8" font-weight="600" letter-spacing="2.2">CERTIFICATE</text>
											<line x1="66" y1="41" x2="114" y2="41" stroke="#18181b" stroke-width="1.1" />
											<rect x="44" y="54" width="92" height="3.2" rx="1.6" fill="#a1a1aa" />
											<rect x="54" y="63" width="72" height="3" rx="1.5" fill="#d4d4d8" />
											<line x1="30" y1="95" x2="136" y2="95" stroke="#a1a1aa" stroke-width="0.8" />
											<rect x="147" y="93" width="15" height="15" fill="#f4f4f5" stroke="#18181b" stroke-width="0.9" />
										</svg>
									{else}
										<svg class="acm-preset-svg" viewBox="0 0 180 128" width="180" height="128">
											<rect x="2" y="2" width="176" height="124" rx="2" fill="#ffffff" stroke="#cbd5e1" stroke-width="1.2" />
											<rect x="2" y="2" width="176" height="30" fill="#f1f5f9" />
											<rect x="2" y="106" width="176" height="20" fill="#f1f5f9" />
											<rect x="2" y="2" width="9" height="124" fill="#1e3a8a" />
											<rect x="11" y="2" width="167" height="4.5" fill="#1e3a8a" />
											<line x1="11" y1="32" x2="178" y2="32" stroke="#c59b27" stroke-width="1.6" />
											<polygon points="148,6.5 162,6.5 162,36 155,30 148,36" fill="#1e3a8a" />
											<circle cx="155" cy="19" r="6" fill="#c59b27" />
											<circle cx="155" cy="19" r="3.4" fill="#1e3a8a" stroke="#ffffff" stroke-width="0.7" />
											<text x="22" y="22" fill="#1e3a8a" font-family="sans-serif" font-size="9" font-weight="bold">OFFICIAL CERTIFICATE</text>
											<rect x="24" y="49" width="114" height="4.5" rx="2" fill="#94a3b8" />
											<rect x="34" y="59" width="96" height="3.2" rx="1.6" fill="#cbd5e1" />
											<rect x="44" y="67" width="76" height="3.2" rx="1.6" fill="#e2e8f0" />
											<line x1="24" y1="95" x2="128" y2="95" stroke="#94a3b8" stroke-width="1" />
											<rect x="148" y="89" width="16" height="16" fill="#eff6ff" stroke="#1e3a8a" stroke-width="1" />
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
									<div class="acm-canvas-controls">
										<button type="button" class="acm-chip-action acm-undo-btn" title="Ctrl+Z" disabled>{translate key="plugins.generic.academicCertificate.designer.undo"}</button>
										<button type="button" class="acm-chip-action acm-redo-btn" title="Ctrl+Y" disabled>{translate key="plugins.generic.academicCertificate.designer.redo"}</button>
										<span>A4 ({$a4LandscapeWidthMm|escape} × {$a4LandscapeHeightMm|escape} mm)</span>
									</div>
								</div>

								<div class="acm-canvas-wrap">
									<div class="acm-canvas{if $pageOrientation == 'P'} is-portrait{/if}">
										<div class="acm-preset-overlay" aria-hidden="true"></div>
										<div class="acm-snap-guide-v" aria-hidden="true"></div>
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

									{fbvFormSection title="plugins.generic.academicCertificate.settings.overlayBlocks"}
										<div class="acm-overlay-toggles">
											<label><input type="checkbox" class="acm-block-toggle" data-block="signature" /> {translate key="plugins.generic.academicCertificate.designer.showSignature"}</label>
											<label><input type="checkbox" class="acm-block-toggle" data-block="seal" /> {translate key="plugins.generic.academicCertificate.designer.showSeal"}</label>
										</div>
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

					<div class="acm:flex acm:min-w-0 acm:flex-col acm:gap-4.5">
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

						<section class="acm-card" id="certificateOverlays">
							<div class="acm-card-header">
								<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.settings.overlaysTitle"}</h3>
							</div>

							{fbvFormSection title="plugins.generic.academicCertificate.settings.signatureImage" description="plugins.generic.academicCertificate.settings.signatureImageDescription"}
								<input type="file" id="signatureImage" name="signatureImage" accept="image/jpeg,image/png" class="pkp_form_file certificate-background-upload" />
								{if $backgroundImages.signatureImage}
									<p class="acm-upload-status">{translate key="plugins.generic.academicCertificate.settings.currentImage"}: {$backgroundImages.signatureImage.name|escape}</p>
									<label class="acm-clear-check"><input type="checkbox" name="clearSignatureImage" value="1" /> {translate key="plugins.generic.academicCertificate.settings.removeImage"}</label>
								{/if}
							{/fbvFormSection}

							{fbvFormSection title="plugins.generic.academicCertificate.settings.sealImage" description="plugins.generic.academicCertificate.settings.sealImageDescription"}
								<input type="file" id="sealImage" name="sealImage" accept="image/jpeg,image/png" class="pkp_form_file certificate-background-upload" />
								{if $backgroundImages.sealImage}
									<p class="acm-upload-status">{translate key="plugins.generic.academicCertificate.settings.currentImage"}: {$backgroundImages.sealImage.name|escape}</p>
									<label class="acm-clear-check"><input type="checkbox" name="clearSealImage" value="1" /> {translate key="plugins.generic.academicCertificate.settings.removeImage"}</label>
								{/if}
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
						<label for="batchReviewers" class="acm:mb-1.5 acm:block acm:text-xs acm:font-semibold acm:text-slate-700">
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
						<p class="description acm:mt-1.5 acm:mb-3">{translate key="plugins.generic.academicCertificate.batch.selectMultipleHint"}</p>

						<label class="acm-notify-check">
							<input type="checkbox" id="batchNotify" value="1" />
							{translate key="plugins.generic.academicCertificate.tools.sendEmailNotification"}
						</label>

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

					<label for="issueAcceptanceSubmissionId" class="acm:block acm:text-xs acm:font-semibold acm:text-slate-700">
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
					<label class="acm-notify-check">
						<input type="checkbox" id="acceptanceNotify" value="1" />
						{translate key="plugins.generic.academicCertificate.tools.sendEmailNotification"}
					</label>

					<div id="issueAcceptanceResult" role="status" aria-live="polite" style="display: none;"></div>
				</section>

				{* Editorial Service Certificate Issuance *}
				<section class="acm-card">
					<div class="acm-card-header">
						<div>
							<h3 class="acm-card-title">{translate key="plugins.generic.academicCertificate.issueEditor.title"}</h3>
							<p class="acm-card-desc">{translate key="plugins.generic.academicCertificate.issueEditor.description"}</p>
						</div>
					</div>

					<label for="issueEditorUserId" class="acm:mb-1.5 acm:block acm:text-xs acm:font-semibold acm:text-slate-700">
						{translate key="plugins.generic.academicCertificate.issueEditor.selectEditor"}
					</label>
					<select id="issueEditorUserId" class="acm-select-input">
						<option value="">— {translate key="plugins.generic.academicCertificate.issueEditor.selectEditor"} —</option>
						{if $eligibleEditors}
							{foreach from=$eligibleEditors item=editor}
								<option value="{$editor.id|escape}">{$editor.name|escape} ({$editor.roleLabel|escape})</option>
							{/foreach}
						{/if}
					</select>

					<div class="acm-inline-input-row">
						<input type="number" id="issueEditorSubmissionId" min="0" placeholder="{translate key="plugins.generic.academicCertificate.issueEditor.submissionIdOptional"}" class="acm-number-input" />
						<input type="text" id="issueEditorRoleType" maxlength="80" placeholder="{translate key="plugins.generic.academicCertificate.issueEditor.roleLabelPlaceholder"}" class="acm-text-input" />
					</div>
					<label class="acm-notify-check">
						<input type="checkbox" id="editorNotify" value="1" />
						{translate key="plugins.generic.academicCertificate.tools.sendEmailNotification"}
					</label>

					<div class="acm-inline-actions acm:mt-3">
						<button type="button" id="issueEditorBtn" class="acm-btn acm-btn-primary">
							{translate key="plugins.generic.academicCertificate.issueEditor.issue"}
						</button>
						<span id="issueEditorProgress" class="acm-progress-inline" style="display: none;">
							<span class="pkp_spinner"></span> {translate key="plugins.generic.academicCertificate.issueEditor.issuing"}
						</span>
					</div>
					<div id="issueEditorResult" role="status" aria-live="polite" style="display: none;"></div>
				</section>
			</div>

			{* Issued Certificates Registry *}
			<section class="acm-card acm:mt-4.5" id="acmRegistryCard">
				<div class="acm-card-header">
					<div>
						<h3 id="acmRegistryHeading" class="acm-card-title">{translate key="plugins.generic.academicCertificate.registry.title"}</h3>
						<p class="acm-card-desc">{translate key="plugins.generic.academicCertificate.registry.description"}</p>
					</div>
					<a href="{url router=$smarty.const.ROUTE_COMPONENT component="grid.settings.plugins.SettingsPluginGridHandler" op="manage" category="generic" plugin=$pluginName verb="exportCertificatesCsv"}" id="acmExportCsvBtn" class="acm-btn acm-btn-secondary">
						{translate key="plugins.generic.academicCertificate.registry.exportCsv"}
					</a>
				</div>

				<div class="acm-registry-toolbar">
					<input type="text" id="acmRegistrySearch" placeholder="{translate key="plugins.generic.academicCertificate.registry.searchPlaceholder"}" class="acm-text-input" />
					<select id="acmRegistryType" class="acm-select-compact">
						<option value="">{translate key="plugins.generic.academicCertificate.myCertificates.filterAll"}</option>
						<option value="reviewer">{translate key="plugins.generic.academicCertificate.certificateType.reviewer"}</option>
						<option value="acceptance">{translate key="plugins.generic.academicCertificate.certificateType.acceptance"}</option>
						<option value="author">{translate key="plugins.generic.academicCertificate.certificateType.author"}</option>
						<option value="editor">{translate key="plugins.generic.academicCertificate.certificateType.editor"}</option>
					</select>
					<select id="acmRegistryStatus" class="acm-select-compact">
						<option value="">{translate key="plugins.generic.academicCertificate.registry.allStatuses"}</option>
						<option value="valid">{translate key="plugins.generic.academicCertificate.status.valid"}</option>
						<option value="revoked">{translate key="plugins.generic.academicCertificate.status.revoked"}</option>
					</select>
					<button type="button" id="acmRegistryRefreshBtn" class="acm-btn acm-btn-secondary">
						{translate key="plugins.generic.academicCertificate.registry.refresh"}
					</button>
				</div>

				<div class="acm-registry-table-wrap" tabindex="0" role="region" aria-labelledby="acmRegistryHeading">
					<table class="acm-registry-table">
						<thead>
							<tr>
								<th>{translate key="plugins.generic.academicCertificate.myCertificates.certificateNumber"}</th>
								<th>{translate key="plugins.generic.academicCertificate.myCertificates.certificateType"}</th>
								<th>{translate key="plugins.generic.academicCertificate.registry.recipient"}</th>
								<th>{translate key="plugins.generic.academicCertificate.myCertificates.dateIssued"}</th>
								<th>{translate key="plugins.generic.academicCertificate.myCertificates.status"}</th>
								<th>{translate key="plugins.generic.academicCertificate.registry.notified"}</th>
								<th>{translate key="plugins.generic.academicCertificate.myCertificates.actions"}</th>
							</tr>
						</thead>
						<tbody id="acmRegistryBody">
							<tr><td colspan="7" class="acm-registry-empty">{translate key="plugins.generic.academicCertificate.registry.loading"}</td></tr>
						</tbody>
					</table>
				</div>
				<div id="acmRegistryStatusMsg" class="acm-alert" style="display:none;"></div>
			</section>
		</div>
	</div>
</div>
