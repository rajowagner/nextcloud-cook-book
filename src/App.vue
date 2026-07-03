<template>
	<NcContent app-name="mdcookbook">
		<NcAppNavigation>
			<template #list>
				<NcAppNavigationItem :name="t('mdcookbook', 'All recipes')"
					:active="isAllActive"
					@click="showAll">
					<template #icon>
						<ChefHat :size="20" />
					</template>
				</NcAppNavigationItem>

				<NcAppNavigationItem :name="t('mdcookbook', 'New recipe')"
					@click="$router.push({ name: 'new' })">
					<template #icon>
						<Plus :size="20" />
					</template>
				</NcAppNavigationItem>

				<NcAppNavigationCaption v-if="store.categories.length"
					:name="t('mdcookbook', 'Categories')" />
				<NcAppNavigationItem v-for="cat in store.categories"
					:key="'cat-' + cat.name"
					:name="`${cat.name} (${cat.count})`"
					:active="store.filters.category === cat.name"
					@click="filterCategory(cat.name)">
					<template #icon>
						<FolderOutline :size="20" />
					</template>
				</NcAppNavigationItem>

				<NcAppNavigationCaption v-if="store.tags.length"
					:name="t('mdcookbook', 'Tags')" />
				<NcAppNavigationItem v-for="tag in store.tags"
					:key="'tag-' + tag.name"
					:name="`${tag.name} (${tag.count})`"
					:active="store.filters.tag === tag.name"
					@click="filterTag(tag.name)">
					<template #icon>
						<TagOutline :size="20" />
					</template>
				</NcAppNavigationItem>
			</template>

			<template #footer>
				<NcAppNavigationSettings :name="t('mdcookbook', 'Cookbook settings')">
					<NcTextField :model-value="recipeFolder"
						:label="t('mdcookbook', 'Recipe folder')"
						@update:model-value="recipeFolder = $event" />
					<NcButton class="settings-action" @click="saveFolder">
						{{ t('mdcookbook', 'Save folder & rescan') }}
					</NcButton>
					<NcButton class="settings-action" @click="rescan">
						<template #icon>
							<Refresh :size="20" />
						</template>
						{{ t('mdcookbook', 'Rescan recipes') }}
					</NcButton>
					<p v-if="settingsMessage" class="settings-message">{{ settingsMessage }}</p>
				</NcAppNavigationSettings>
			</template>
		</NcAppNavigation>

		<NcAppContent>
			<router-view />
		</NcAppContent>
	</NcContent>
</template>

<script>
import NcContent from '@nextcloud/vue/components/NcContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcAppNavigationItem from '@nextcloud/vue/components/NcAppNavigationItem'
import NcAppNavigationCaption from '@nextcloud/vue/components/NcAppNavigationCaption'
import NcAppNavigationSettings from '@nextcloud/vue/components/NcAppNavigationSettings'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcButton from '@nextcloud/vue/components/NcButton'

import ChefHat from 'vue-material-design-icons/ChefHat.vue'
import Plus from 'vue-material-design-icons/Plus.vue'
import FolderOutline from 'vue-material-design-icons/FolderOutline.vue'
import TagOutline from 'vue-material-design-icons/TagOutline.vue'
import Refresh from 'vue-material-design-icons/Refresh.vue'

import { translate as t } from '@nextcloud/l10n'
import api from './api/client.js'
import { useRecipesStore } from './store/recipes.js'

export default {
	name: 'App',
	components: {
		NcContent,
		NcAppNavigation,
		NcAppNavigationItem,
		NcAppNavigationCaption,
		NcAppNavigationSettings,
		NcAppContent,
		NcTextField,
		NcButton,
		ChefHat,
		Plus,
		FolderOutline,
		TagOutline,
		Refresh,
	},

	setup() {
		return { store: useRecipesStore() }
	},

	data() {
		return {
			recipeFolder: '',
			settingsMessage: '',
		}
	},

	computed: {
		isAllActive() {
			return this.$route.name === 'list'
				&& !this.store.filters.category
				&& !this.store.filters.tag
		},
	},

	async mounted() {
		await Promise.all([
			this.store.fetchRecipes(),
			this.store.fetchTaxonomy(),
		])
		try {
			const config = await api.getConfig()
			this.recipeFolder = config.recipeFolder
		} catch (e) {
			// non-fatal: settings panel just starts empty
		}
	},

	methods: {
		async saveFolder() {
			const result = await api.setConfig(this.recipeFolder)
			this.recipeFolder = result.recipeFolder
			await this.refreshAll()
			this.settingsMessage = t('mdcookbook', 'Saved. {n} recipes indexed.', { n: result.indexed })
		},

		async rescan() {
			const result = await api.reindex()
			await this.refreshAll()
			this.settingsMessage = t('mdcookbook', '{n} recipes indexed.', { n: result.indexed })
		},

		async refreshAll() {
			await Promise.all([this.store.fetchRecipes(), this.store.fetchTaxonomy()])
		},

		showAll() {
			this.store.clearFilters()
			this.$router.push({ name: 'list' })
		},
		filterCategory(name) {
			this.store.setFilter({ category: name, tag: null })
			this.$router.push({ name: 'list' })
		},
		filterTag(name) {
			this.store.setFilter({ tag: name, category: null })
			this.$router.push({ name: 'list' })
		},
	},
}
</script>
