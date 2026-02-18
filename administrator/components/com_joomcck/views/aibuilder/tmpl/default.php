<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();
?>

<div id="ai-builder-app" class="container mt-4">
	<div class="row">
		<div class="col-md-8 offset-md-2">
			<div class="card">
				<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
					<h3 class="mb-0">JoomCCK AI Builder</h3>
					<span class="badge bg-light text-primary">Turn-based Builder</span>
				</div>
				<div class="card-body chat-container" style="height: 400px; overflow-y: auto;">
					<div v-for="(msg, index) in history" :key="index" :class="['mb-3', msg.role === 'user' ? 'text-end' : '']">
						<div :class="['inline-block p-2 rounded', msg.role === 'user' ? 'bg-primary text-white' : 'bg-light']">
							<strong>{{ msg.role === 'user' ? 'You' : 'AI' }}:</strong>
							<div v-html="renderMarkdown(msg.content)"></div>
						</div>
					</div>
					<div v-if="loading" class="text-center">
						<div class="spinner-border text-primary" role="status">
							<span class="visually-hidden">Loading...</span>
						</div>
					</div>
				</div>
				<div class="card-footer">
					<div class="input-group">
						<input type="text" v-model="userInput" @keyup.enter="sendMessage" class="form-control" placeholder="Describe what you want to build..." :disabled="loading">
						<button @click="sendMessage" class="btn btn-primary" :disabled="loading">Send</button>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
	const { createApp } = Vue;
	const options = joomla.getOptions('com_joomcck.aibuilder');

	createApp({
		data() {
			return {
				userInput: '',
				history: [
					{ role: 'assistant', content: 'Hello! I am your JoomCCK AI Builder. I can help you create sections, content types, and fields. What would you like to build today?' }
				],
				loading: false
			}
		},
		methods: {
			async sendMessage() {
				if (!this.userInput.trim()) return;

				const message = this.userInput;
				this.history.push({ role: 'user', content: message });
				this.userInput = '';
				this.loading = true;

				try {
					const response = await fetch(`${options.root}administrator/index.php?option=com_joomcck&task=aibuilder.chat&format=json`, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/x-www-form-urlencoded',
						},
						body: new URLSearchParams({
							message: message,
							history: JSON.stringify(this.history.slice(0, -1)),
							[options.token]: 1
						})
					});

					const result = await response.json();
					if (result.success) {
						this.history.push({ role: 'assistant', content: result.result.message });
					} else {
						this.history.push({ role: 'assistant', content: 'Error: ' + result.error });
					}
				} catch (e) {
					this.history.push({ role: 'assistant', content: 'Network error occurred.' });
				} finally {
					this.loading = false;
					this.scrollToBottom();
				}
			},
			renderMarkdown(text) {
				// Simple markdown-to-html or just return text for now
				return text.replace(/\n/g, '<br>');
			},
			scrollToBottom() {
				setTimeout(() => {
					const container = this.$el.querySelector('.chat-container');
					container.scrollTop = container.scrollHeight;
				}, 100);
			}
		}
	}).mount('#ai-builder-app');
});
</script>

<style>
.chat-container {
	border: 1px solid #dee2e6;
	background: #f8f9fa;
}
.inline-block {
	display: inline-block;
	max-width: 80%;
}
</style>
