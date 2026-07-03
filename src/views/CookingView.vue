<template>
	<div class="cooking" @touchstart="onTouchStart" @touchend="onTouchEnd">
		<NcLoadingIcon v-if="loading" :size="44" class="cooking__loading" />

		<template v-else-if="recipe">
			<header class="cooking__header">
				<NcButton type="tertiary" :aria-label="t('mdcookbook', 'Exit cooking mode')" @click="exit">
					<template #icon>
						<Close :size="24" />
					</template>
				</NcButton>
				<h1 class="cooking__title">{{ recipe.title }}</h1>
				<NcButton type="tertiary"
					:aria-label="t('mdcookbook', 'Ingredients')"
					@click="showIngredients = !showIngredients">
					<template #icon>
						<FormatListChecks :size="24" />
					</template>
				</NcButton>
			</header>

			<div v-if="showIngredients" class="cooking__ingredients">
				<ServingScaler v-if="recipe.servings" v-model="servings" />
				<IngredientList :ingredients="recipe.ingredients"
					:base-servings="recipe.servings"
					:servings="servings"
					:checkable="true" />
			</div>

			<main class="cooking__step">
				<div class="cooking__progress">
					{{ t('mdcookbook', 'Step {current} of {total}', { current: current + 1, total: steps.length }) }}
				</div>
				<p class="cooking__step-text">{{ steps[current] }}</p>
			</main>

			<footer class="cooking__nav">
				<NcButton :wide="true"
					:disabled="current === 0"
					@click="prev">
					<template #icon>
						<ChevronLeft :size="24" />
					</template>
					{{ t('mdcookbook', 'Previous') }}
				</NcButton>
				<NcButton :wide="true"
					type="primary"
					:disabled="current >= steps.length - 1"
					@click="next">
					{{ t('mdcookbook', 'Next') }}
					<template #icon>
						<ChevronRight :size="24" />
					</template>
				</NcButton>
			</footer>
		</template>
	</div>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import Close from 'vue-material-design-icons/Close.vue'
import ChevronLeft from 'vue-material-design-icons/ChevronLeft.vue'
import ChevronRight from 'vue-material-design-icons/ChevronRight.vue'
import FormatListChecks from 'vue-material-design-icons/FormatListChecks.vue'

import IngredientList from '../components/IngredientList.vue'
import ServingScaler from '../components/ServingScaler.vue'
import api from '../api/client.js'

export default {
	name: 'CookingView',
	components: {
		NcButton, NcLoadingIcon, Close, ChevronLeft, ChevronRight,
		FormatListChecks, IngredientList, ServingScaler,
	},

	props: {
		uuid: { type: String, required: true },
	},

	data() {
		return {
			recipe: null,
			servings: 1,
			current: 0,
			showIngredients: false,
			loading: true,
			wakeLock: null,
			touchX: null,
		}
	},

	computed: {
		steps() {
			return this.recipe?.steps?.length ? this.recipe.steps : ['']
		},
	},

	async mounted() {
		try {
			this.recipe = await api.getRecipe(this.uuid)
			this.servings = this.recipe.servings || 1
		} finally {
			this.loading = false
		}
		await this.requestWakeLock()
		document.addEventListener('keydown', this.onKey)
		document.addEventListener('visibilitychange', this.onVisibility)
	},

	beforeUnmount() {
		this.releaseWakeLock()
		document.removeEventListener('keydown', this.onKey)
		document.removeEventListener('visibilitychange', this.onVisibility)
	},

	methods: {
		next() {
			if (this.current < this.steps.length - 1) {
				this.current++
			}
		},
		prev() {
			if (this.current > 0) {
				this.current--
			}
		},
		exit() {
			this.$router.push({ name: 'detail', params: { uuid: this.uuid } })
		},

		onKey(e) {
			if (e.key === 'ArrowRight') this.next()
			else if (e.key === 'ArrowLeft') this.prev()
			else if (e.key === 'Escape') this.exit()
		},

		onTouchStart(e) {
			this.touchX = e.changedTouches[0].clientX
		},
		onTouchEnd(e) {
			if (this.touchX === null) {
				return
			}
			const dx = e.changedTouches[0].clientX - this.touchX
			if (Math.abs(dx) > 60) {
				dx < 0 ? this.next() : this.prev()
			}
			this.touchX = null
		},

		// The wake lock is released by the browser when the tab is hidden, so
		// re-acquire it when the user returns.
		async requestWakeLock() {
			if (!('wakeLock' in navigator)) {
				return
			}
			try {
				this.wakeLock = await navigator.wakeLock.request('screen')
			} catch (e) {
				this.wakeLock = null
			}
		},
		releaseWakeLock() {
			if (this.wakeLock) {
				this.wakeLock.release().catch(() => {})
				this.wakeLock = null
			}
		},
		onVisibility() {
			if (document.visibilityState === 'visible') {
				this.requestWakeLock()
			}
		},
	},
}
</script>

<style scoped lang="scss">
.cooking {
	position: fixed;
	inset: 0;
	z-index: 10000;
	background: var(--color-main-background);
	display: flex;
	flex-direction: column;

	&__header {
		display: flex;
		align-items: center;
		justify-content: space-between;
		gap: 8px;
		padding: 8px 12px;
		border-bottom: 1px solid var(--color-border);
	}

	&__title {
		font-size: 1.1rem;
		margin: 0;
		flex: 1;
		text-align: center;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}

	&__ingredients {
		padding: 12px 16px;
		border-bottom: 1px solid var(--color-border);
		max-height: 40vh;
		overflow-y: auto;
	}

	&__step {
		flex: 1;
		display: flex;
		flex-direction: column;
		justify-content: center;
		align-items: center;
		padding: 24px;
		text-align: center;
	}

	&__progress {
		color: var(--color-text-maxcontrast);
		margin-bottom: 24px;
		font-size: 1rem;
	}

	&__step-text {
		font-size: clamp(1.4rem, 5vw, 2.2rem);
		line-height: 1.4;
		max-width: 700px;
	}

	&__nav {
		display: flex;
		gap: 12px;
		padding: 16px;
		padding-bottom: max(16px, env(safe-area-inset-bottom));
	}

	&__loading {
		margin: auto;
	}
}
</style>
