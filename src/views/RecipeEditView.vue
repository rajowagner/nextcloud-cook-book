<template>
	<div class="recipe-edit">
		<div class="recipe-edit__toolbar">
			<NcButton type="tertiary" @click="cancel">
				<template #icon>
					<ArrowLeft :size="20" />
				</template>
				{{ t('mdcookbook', 'Cancel') }}
			</NcButton>
			<NcButton type="primary" :disabled="saving || !form.title" @click="save">
				<template #icon>
					<ContentSave :size="20" />
				</template>
				{{ t('mdcookbook', 'Save') }}
			</NcButton>
		</div>

		<NcLoadingIcon v-if="loading" :size="44" class="recipe-edit__loading" />

		<form v-else class="recipe-edit__form" @submit.prevent="save">
			<NcTextField :model-value="form.title"
				:label="t('mdcookbook', 'Title')"
				:required="true"
				@update:model-value="form.title = $event" />

			<NcTextArea :model-value="form.description"
				:label="t('mdcookbook', 'Short description')"
				@update:model-value="form.description = $event" />

			<div class="recipe-edit__row">
				<NcTextField type="number" :model-value="form.servings"
					:label="t('mdcookbook', 'Servings')"
					@update:model-value="form.servings = $event" />
				<NcTextField type="number" :model-value="form.prepTime"
					:label="t('mdcookbook', 'Prep time (min)')"
					@update:model-value="form.prepTime = $event" />
				<NcTextField type="number" :model-value="form.cookTime"
					:label="t('mdcookbook', 'Cook time (min)')"
					@update:model-value="form.cookTime = $event" />
			</div>

			<div class="recipe-edit__row">
				<NcTextField :model-value="form.categories"
					:label="t('mdcookbook', 'Categories (comma separated)')"
					@update:model-value="form.categories = $event" />
				<NcTextField :model-value="form.tags"
					:label="t('mdcookbook', 'Tags (comma separated)')"
					@update:model-value="form.tags = $event" />
			</div>

			<section>
				<label class="recipe-edit__label">{{ t('mdcookbook', 'Image') }}</label>
				<div class="recipe-edit__image">
					<img v-if="imagePreview" :src="imagePreview" alt="" class="recipe-edit__thumb">
					<input type="file" accept="image/*" @change="onImagePick">
				</div>
			</section>

			<section>
				<label class="recipe-edit__label">{{ t('mdcookbook', 'Ingredients') }}</label>
				<div v-for="(ing, i) in form.ingredients" :key="i" class="recipe-edit__ingredient">
					<NcTextField class="qty" type="number"
						:model-value="ing.qty"
						:label="t('mdcookbook', 'Qty')"
						@update:model-value="ing.qty = $event" />
					<NcTextField class="unit"
						:model-value="ing.unit"
						:label="t('mdcookbook', 'Unit')"
						@update:model-value="ing.unit = $event" />
					<NcTextField class="item"
						:model-value="ing.item"
						:label="t('mdcookbook', 'Ingredient')"
						@update:model-value="ing.item = $event" />
					<NcButton type="tertiary"
						:aria-label="t('mdcookbook', 'Remove ingredient')"
						@click="removeIngredient(i)">
						<template #icon>
							<Close :size="18" />
						</template>
					</NcButton>
				</div>
				<NcButton @click="addIngredient">
					<template #icon>
						<Plus :size="20" />
					</template>
					{{ t('mdcookbook', 'Add ingredient') }}
				</NcButton>
			</section>

			<section>
				<label class="recipe-edit__label">{{ t('mdcookbook', 'Instructions (Markdown, one step per line)') }}</label>
				<NcTextArea :model-value="form.instructions"
					:rows="10"
					@update:model-value="form.instructions = $event" />
			</section>

			<section>
				<label class="recipe-edit__label">{{ t('mdcookbook', 'Related recipes') }}</label>
				<RelatedPicker v-model="form.related"
					:candidates="candidates"
					:current-uuid="uuid || ''" />
			</section>
		</form>
	</div>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcTextArea from '@nextcloud/vue/components/NcTextArea'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import ArrowLeft from 'vue-material-design-icons/ArrowLeft.vue'
import ContentSave from 'vue-material-design-icons/ContentSave.vue'
import Plus from 'vue-material-design-icons/Plus.vue'
import Close from 'vue-material-design-icons/Close.vue'

import RelatedPicker from '../components/RelatedPicker.vue'
import api from '../api/client.js'
import { useRecipesStore } from '../store/recipes.js'

const emptyForm = () => ({
	title: '',
	description: '',
	servings: '',
	prepTime: '',
	cookTime: '',
	categories: '',
	tags: '',
	ingredients: [{ qty: '', unit: '', item: '' }],
	instructions: '',
	related: [],
})

export default {
	name: 'RecipeEditView',
	components: {
		NcButton, NcTextField, NcTextArea, NcLoadingIcon,
		ArrowLeft, ContentSave, Plus, Close, RelatedPicker,
	},

	props: {
		uuid: { type: String, default: null },
	},

	setup() {
		return { store: useRecipesStore() }
	},

	data() {
		return {
			form: emptyForm(),
			imageFile: null,
			imagePreview: null,
			loading: false,
			saving: false,
		}
	},

	computed: {
		isEdit() {
			return !!this.uuid
		},
		candidates() {
			return this.store.recipes.map((r) => ({ uuid: r.uuid, title: r.title }))
		},
	},

	async mounted() {
		if (!this.store.recipes.length) {
			await this.store.fetchRecipes()
		}
		if (this.isEdit) {
			await this.load()
		}
	},

	methods: {
		async load() {
			this.loading = true
			try {
				const r = await api.getRecipe(this.uuid)
				this.form = {
					title: r.title,
					description: r.description,
					servings: r.servings ?? '',
					prepTime: r.prepTime ?? '',
					cookTime: r.cookTime ?? '',
					categories: (r.categories || []).join(', '),
					tags: (r.tags || []).join(', '),
					ingredients: r.ingredients.length
						? r.ingredients.map((i) => ({ qty: i.qty ?? '', unit: i.unit ?? '', item: i.item }))
						: [{ qty: '', unit: '', item: '' }],
					instructions: r.instructions,
					related: r.related || [],
				}
				if (r.image) {
					this.imagePreview = api.imageUrl(this.uuid)
				}
			} finally {
				this.loading = false
			}
		},

		addIngredient() {
			this.form.ingredients.push({ qty: '', unit: '', item: '' })
		},

		removeIngredient(i) {
			this.form.ingredients.splice(i, 1)
		},

		onImagePick(event) {
			const file = event.target.files[0]
			if (!file) {
				return
			}
			this.imageFile = file
			this.imagePreview = URL.createObjectURL(file)
		},

		toPayload() {
			const num = (v) => (v === '' || v === null ? null : Number(v))
			return {
				title: this.form.title.trim(),
				description: this.form.description,
				servings: num(this.form.servings),
				prepTime: num(this.form.prepTime),
				cookTime: num(this.form.cookTime),
				categories: this.form.categories.split(',').map((s) => s.trim()).filter(Boolean),
				tags: this.form.tags.split(',').map((s) => s.trim()).filter(Boolean),
				ingredients: this.form.ingredients
					.filter((i) => String(i.item).trim() !== '')
					.map((i) => ({
						qty: i.qty === '' || i.qty === null ? null : Number(i.qty),
						unit: i.unit || null,
						item: i.item,
					})),
				instructions: this.form.instructions,
				related: this.form.related,
			}
		},

		async save() {
			this.saving = true
			try {
				const payload = this.toPayload()
				const recipe = this.isEdit
					? await api.updateRecipe(this.uuid, payload)
					: await api.createRecipe(payload)

				if (this.imageFile) {
					await api.uploadImage(recipe.uuid, this.imageFile)
				}

				await Promise.all([this.store.fetchRecipes(), this.store.fetchTaxonomy()])
				this.$router.push({ name: 'detail', params: { uuid: recipe.uuid } })
			} finally {
				this.saving = false
			}
		},

		cancel() {
			if (this.isEdit) {
				this.$router.push({ name: 'detail', params: { uuid: this.uuid } })
			} else {
				this.$router.push({ name: 'list' })
			}
		},
	},
}
</script>

<style scoped lang="scss">
.recipe-edit {
	padding: 16px;
	max-width: 800px;
	margin: 0 auto;

	&__toolbar {
		display: flex;
		justify-content: space-between;
		margin-bottom: 16px;
	}

	&__form {
		display: flex;
		flex-direction: column;
		gap: 16px;
	}

	&__row {
		display: flex;
		gap: 12px;
		flex-wrap: wrap;

		> * {
			flex: 1;
			min-width: 120px;
		}
	}

	&__label {
		display: block;
		font-weight: bold;
		margin-bottom: 8px;
	}

	&__ingredient {
		display: flex;
		gap: 8px;
		align-items: flex-end;
		margin-bottom: 8px;

		.qty { max-width: 90px; }
		.unit { max-width: 110px; }
		.item { flex: 1; }
	}

	&__image {
		display: flex;
		align-items: center;
		gap: 16px;
	}

	&__thumb {
		width: 120px;
		height: 90px;
		object-fit: cover;
		border-radius: var(--border-radius);
	}

	&__loading {
		margin-top: 64px;
	}
}
</style>
