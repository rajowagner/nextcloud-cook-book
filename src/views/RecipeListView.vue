<template>
	<div class="recipe-list">
		<div class="recipe-list__header">
			<NcTextField class="recipe-list__search"
				:model-value="store.filters.search"
				:label="t('mdcookbook', 'Search recipes')"
				trailing-button-icon="close"
				:show-trailing-button="!!store.filters.search"
				@update:model-value="onSearch"
				@trailing-button-click="onSearch('')">
				<Magnify :size="20" />
			</NcTextField>

			<NcButton type="primary" @click="$router.push({ name: 'new' })">
				<template #icon>
					<Plus :size="20" />
				</template>
				{{ t('mdcookbook', 'New recipe') }}
			</NcButton>
		</div>

		<NcLoadingIcon v-if="store.loading" :size="44" class="recipe-list__loading" />

		<NcEmptyContent v-else-if="!store.recipes.length"
			:name="t('mdcookbook', 'No recipes found')"
			:description="t('mdcookbook', 'Create your first recipe to get cooking.')">
			<template #icon>
				<ChefHat :size="20" />
			</template>
		</NcEmptyContent>

		<div v-else class="recipe-list__grid">
			<RecipeCard v-for="recipe in store.recipes" :key="recipe.uuid" :recipe="recipe" />
		</div>
	</div>
</template>

<script>
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import Magnify from 'vue-material-design-icons/Magnify.vue'
import Plus from 'vue-material-design-icons/Plus.vue'
import ChefHat from 'vue-material-design-icons/ChefHat.vue'

import RecipeCard from '../components/RecipeCard.vue'
import { useRecipesStore } from '../store/recipes.js'

export default {
	name: 'RecipeListView',
	components: {
		NcTextField, NcButton, NcLoadingIcon, NcEmptyContent,
		Magnify, Plus, ChefHat, RecipeCard,
	},

	setup() {
		return { store: useRecipesStore() }
	},

	data() {
		return { searchTimer: null }
	},

	methods: {
		onSearch(value) {
			clearTimeout(this.searchTimer)
			this.searchTimer = setTimeout(() => {
				this.store.setFilter({ search: value })
			}, 250)
		},
	},
}
</script>

<style scoped lang="scss">
.recipe-list {
	padding: 16px;

	&__header {
		display: flex;
		gap: 12px;
		align-items: flex-end;
		margin-bottom: 16px;
		// Leave room for the NcAppContent navigation-toggle, which floats over
		// the top-left corner of the content area.
		padding-inline-start: 44px;
	}

	&__search {
		max-width: 400px;
	}

	&__loading {
		margin-top: 64px;
	}

	&__grid {
		display: grid;
		grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
		gap: 16px;
	}
}
</style>
