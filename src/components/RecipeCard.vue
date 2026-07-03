<template>
	<router-link class="recipe-card" :to="{ name: 'detail', params: { uuid: recipe.uuid } }">
		<div class="recipe-card__image">
			<img v-if="recipe.hasImage" :src="imageUrl" :alt="recipe.title" loading="lazy">
			<ChefHat v-else :size="48" class="recipe-card__placeholder" />
		</div>
		<div class="recipe-card__body">
			<h3 class="recipe-card__title">{{ recipe.title }}</h3>
			<p v-if="recipe.description" class="recipe-card__desc">{{ recipe.description }}</p>
			<div v-if="totalTime" class="recipe-card__meta">
				<ClockOutline :size="16" />
				<span>{{ totalTime }}</span>
			</div>
		</div>
	</router-link>
</template>

<script>
import ChefHat from 'vue-material-design-icons/ChefHat.vue'
import ClockOutline from 'vue-material-design-icons/ClockOutline.vue'
import api from '../api/client.js'
import { formatDuration } from '../utils/format.js'

export default {
	name: 'RecipeCard',
	components: { ChefHat, ClockOutline },

	props: {
		recipe: { type: Object, required: true },
	},

	computed: {
		imageUrl() {
			return api.imageUrl(this.recipe.uuid)
		},
		totalTime() {
			return formatDuration(this.recipe.totalTime)
		},
	},
}
</script>

<style scoped lang="scss">
.recipe-card {
	display: flex;
	flex-direction: column;
	border-radius: var(--border-radius-large);
	overflow: hidden;
	background: var(--color-background-hover);
	color: var(--color-main-text);
	text-decoration: none;
	transition: box-shadow 0.1s ease-in-out;

	&:hover {
		box-shadow: 0 0 0 2px var(--color-primary-element);
	}

	&__image {
		aspect-ratio: 4 / 3;
		display: flex;
		align-items: center;
		justify-content: center;
		background: var(--color-background-dark);

		img {
			width: 100%;
			height: 100%;
			object-fit: cover;
		}
	}

	&__placeholder {
		opacity: 0.3;
	}

	&__body {
		padding: 12px;
	}

	&__title {
		margin: 0 0 4px;
		font-size: 1.1rem;
	}

	&__desc {
		margin: 0 0 8px;
		color: var(--color-text-maxcontrast);
		display: -webkit-box;
		-webkit-line-clamp: 2;
		-webkit-box-orient: vertical;
		overflow: hidden;
	}

	&__meta {
		display: flex;
		align-items: center;
		gap: 4px;
		color: var(--color-text-maxcontrast);
		font-size: 0.9rem;
	}
}
</style>
