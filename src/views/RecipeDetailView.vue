<template>
	<div class="recipe-detail">
		<NcLoadingIcon v-if="loading" :size="44" class="recipe-detail__loading" />

		<template v-else-if="recipe">
			<div class="recipe-detail__toolbar">
				<NcButton type="tertiary" @click="$router.push({ name: 'list' })">
					<template #icon>
						<ArrowLeft :size="20" />
					</template>
					{{ t('mdcookbook', 'Back') }}
				</NcButton>
				<div class="recipe-detail__actions">
					<NcButton type="primary" @click="$router.push({ name: 'cook', params: { uuid } })">
						<template #icon>
							<ChefHat :size="20" />
						</template>
						{{ t('mdcookbook', 'Cook') }}
					</NcButton>
					<NcButton @click="print">
						<template #icon>
							<Printer :size="20" />
						</template>
						{{ t('mdcookbook', 'Print') }}
					</NcButton>
					<NcButton @click="$router.push({ name: 'edit', params: { uuid } })">
						<template #icon>
							<Pencil :size="20" />
						</template>
						{{ t('mdcookbook', 'Edit') }}
					</NcButton>
					<NcButton type="error" @click="remove">
						<template #icon>
							<Delete :size="20" />
						</template>
						{{ t('mdcookbook', 'Delete') }}
					</NcButton>
				</div>
			</div>

			<div id="printable" class="recipe-detail__content">
				<img v-if="recipe.image" :src="imageUrl" :alt="recipe.title" class="recipe-detail__image">

				<h1>{{ recipe.title }}</h1>
				<p v-if="recipe.description" class="recipe-detail__desc">{{ recipe.description }}</p>

				<div class="recipe-detail__meta">
					<span v-if="recipe.prepTime">{{ t('mdcookbook', 'Prep') }}: {{ fmt(recipe.prepTime) }}</span>
					<span v-if="recipe.cookTime">{{ t('mdcookbook', 'Cook') }}: {{ fmt(recipe.cookTime) }}</span>
					<span v-for="cat in recipe.categories" :key="cat" class="recipe-detail__tag">{{ cat }}</span>
					<span v-for="tag in recipe.tags" :key="tag" class="recipe-detail__tag">#{{ tag }}</span>
				</div>

				<div class="recipe-detail__columns">
					<section class="recipe-detail__ingredients">
						<h2>{{ t('mdcookbook', 'Ingredients') }}</h2>
						<ServingScaler v-if="recipe.servings" v-model="servings" class="no-print" />
						<IngredientList :ingredients="recipe.ingredients"
							:base-servings="recipe.servings"
							:servings="servings" />
					</section>

					<section class="recipe-detail__steps">
						<h2>{{ t('mdcookbook', 'Instructions') }}</h2>
						<ol>
							<li v-for="(step, i) in recipe.steps" :key="i">{{ step }}</li>
						</ol>
					</section>
				</div>

				<RelatedRecipes class="no-print" :links="related.links" :backlinks="related.backlinks" />
			</div>
		</template>

		<NcEmptyContent v-else
			:name="t('mdcookbook', 'Recipe not found')">
			<template #icon>
				<ChefHat :size="20" />
			</template>
		</NcEmptyContent>
	</div>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import ArrowLeft from 'vue-material-design-icons/ArrowLeft.vue'
import ChefHat from 'vue-material-design-icons/ChefHat.vue'
import Printer from 'vue-material-design-icons/Printer.vue'
import Pencil from 'vue-material-design-icons/Pencil.vue'
import Delete from 'vue-material-design-icons/Delete.vue'

import IngredientList from '../components/IngredientList.vue'
import ServingScaler from '../components/ServingScaler.vue'
import RelatedRecipes from '../components/RelatedRecipes.vue'
import { translate as t } from '@nextcloud/l10n'
import api from '../api/client.js'
import { useRecipesStore } from '../store/recipes.js'
import { formatDuration } from '../utils/format.js'

export default {
	name: 'RecipeDetailView',
	components: {
		NcButton, NcLoadingIcon, NcEmptyContent,
		ArrowLeft, ChefHat, Printer, Pencil, Delete,
		IngredientList, ServingScaler, RelatedRecipes,
	},

	props: {
		uuid: { type: String, required: true },
	},

	setup() {
		return { store: useRecipesStore() }
	},

	data() {
		return {
			recipe: null,
			related: { links: [], backlinks: [] },
			servings: 1,
			loading: true,
		}
	},

	computed: {
		imageUrl() {
			return api.imageUrl(this.uuid)
		},
	},

	watch: {
		uuid: 'load',
	},

	mounted() {
		this.load()
	},

	methods: {
		fmt: formatDuration,

		async load() {
			this.loading = true
			try {
				this.recipe = await api.getRecipe(this.uuid)
				this.servings = this.recipe.servings || 1
				this.related = await api.getRelated(this.uuid)
			} catch (e) {
				this.recipe = null
			} finally {
				this.loading = false
			}
		},

		print() {
			window.print()
		},

		async remove() {
			if (!window.confirm(t('mdcookbook', 'Delete this recipe?'))) {
				return
			}
			await this.store.remove(this.uuid)
			this.$router.push({ name: 'list' })
		},
	},
}
</script>

<style scoped lang="scss">
.recipe-detail {
	padding: 16px;
	max-width: 900px;
	margin: 0 auto;

	&__toolbar {
		display: flex;
		justify-content: space-between;
		align-items: center;
		flex-wrap: wrap;
		gap: 8px;
		margin-bottom: 16px;
	}

	&__actions {
		display: flex;
		gap: 8px;
		flex-wrap: wrap;
	}

	&__image {
		width: 100%;
		max-height: 360px;
		object-fit: cover;
		border-radius: var(--border-radius-large);
	}

	&__desc {
		color: var(--color-text-maxcontrast);
		font-size: 1.1rem;
	}

	&__meta {
		display: flex;
		flex-wrap: wrap;
		gap: 12px;
		align-items: center;
		margin: 8px 0 16px;
		color: var(--color-text-maxcontrast);
	}

	&__tag {
		background: var(--color-background-hover);
		border-radius: var(--border-radius-pill);
		padding: 2px 10px;
		font-size: 0.85rem;
	}

	&__columns {
		display: grid;
		grid-template-columns: 1fr 2fr;
		gap: 32px;

		@media (max-width: 700px) {
			grid-template-columns: 1fr;
		}
	}

	&__steps ol {
		padding-left: 1.2em;

		li {
			margin-bottom: 12px;
			line-height: 1.5;
		}
	}

	&__loading {
		margin-top: 64px;
	}
}
</style>
