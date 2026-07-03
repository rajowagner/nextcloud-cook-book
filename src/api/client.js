import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

const url = (path) => generateUrl('/apps/mdcookbook' + path)

export default {
	async listRecipes(params = {}) {
		const { data } = await axios.get(url('/api/recipes'), { params })
		return data
	},

	async getRecipe(uuid) {
		const { data } = await axios.get(url(`/api/recipes/${uuid}`))
		return data
	},

	async createRecipe(recipe) {
		const { data } = await axios.post(url('/api/recipes'), recipe)
		return data
	},

	async updateRecipe(uuid, recipe) {
		const { data } = await axios.put(url(`/api/recipes/${uuid}`), recipe)
		return data
	},

	async deleteRecipe(uuid) {
		await axios.delete(url(`/api/recipes/${uuid}`))
	},

	async getRelated(uuid) {
		const { data } = await axios.get(url(`/api/recipes/${uuid}/related`))
		return data
	},

	imageUrl(uuid) {
		return url(`/api/recipes/${uuid}/image`)
	},

	async uploadImage(uuid, file) {
		const form = new FormData()
		form.append('image', file)
		const { data } = await axios.post(url(`/api/recipes/${uuid}/image`), form, {
			headers: { 'Content-Type': 'multipart/form-data' },
		})
		return data
	},

	async getCategories() {
		const { data } = await axios.get(url('/api/categories'))
		return data
	},

	async getTags() {
		const { data } = await axios.get(url('/api/tags'))
		return data
	},

	async reindex() {
		const { data } = await axios.post(url('/api/reindex'))
		return data
	},

	async getConfig() {
		const { data } = await axios.get(url('/api/config'))
		return data
	},

	async setConfig(recipeFolder) {
		const { data } = await axios.put(url('/api/config'), { recipeFolder })
		return data
	},
}
