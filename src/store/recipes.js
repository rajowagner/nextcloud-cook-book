import { defineStore } from 'pinia'
import api from '../api/client.js'

export const useRecipesStore = defineStore('recipes', {
	state: () => ({
		recipes: [],
		categories: [],
		tags: [],
		loading: false,
		filters: {
			search: '',
			category: null,
			tag: null,
		},
	}),

	getters: {
		byUuid: (state) => (uuid) => state.recipes.find((r) => r.uuid === uuid),
	},

	actions: {
		async fetchRecipes() {
			this.loading = true
			try {
				const params = {}
				if (this.filters.search) params.search = this.filters.search
				if (this.filters.category) params.category = this.filters.category
				if (this.filters.tag) params.tag = this.filters.tag
				this.recipes = await api.listRecipes(params)
			} finally {
				this.loading = false
			}
		},

		async fetchTaxonomy() {
			const [categories, tags] = await Promise.all([
				api.getCategories(),
				api.getTags(),
			])
			this.categories = categories
			this.tags = tags
		},

		setFilter(partial) {
			this.filters = { ...this.filters, ...partial }
			return this.fetchRecipes()
		},

		clearFilters() {
			this.filters = { search: '', category: null, tag: null }
			return this.fetchRecipes()
		},

		async remove(uuid) {
			await api.deleteRecipe(uuid)
			this.recipes = this.recipes.filter((r) => r.uuid !== uuid)
		},
	},
})
