<mj-section>
	<mj-column>
		<mj-text>
{if $newsletter_subscriber->getVocative()}
	{t vocative=$newsletter_subscriber->getVocative()}Dobrý den %1,{/t}<br/><br/>
{else}
	{t}Dobrý den,{/t}<br/><br/>
{/if}

{t}děkujeme Vám za registraci k odběru našeho newsletteru.{/t}
		</mj-text>
	</mj-column>
</mj-section>

{content for="extra_message"}
	<p>
		{t}Z odběru e-mailových novinek se můžete kdykoliv odhlásit kliknutím na následující odkaz:{/t}<br/>
		<a href="{$unsubscribe_url}">{$unsubscribe_url}</a>
	</p>
{/content}
