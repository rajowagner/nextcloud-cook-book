import { createRouter, createWebHashHistory } from 'vue-router'

import RecipeListView from './views/RecipeListView.vue'

const routes = [
	{
		path: '/',
		name: 'list',
		component: RecipeListView,
	},
	{
		path: '/new',
		name: 'new',
		component: () => import('./views/RecipeEditView.vue'),
	},
	{
		path: '/:uuid',
		name: 'detail',
		component: () => import('./views/RecipeDetailView.vue'),
		props: true,
	},
	{
		path: '/:uuid/edit',
		name: 'edit',
		component: () => import('./views/RecipeEditView.vue'),
		props: true,
	},
	{
		path: '/:uuid/cook',
		name: 'cook',
		component: () => import('./views/CookingView.vue'),
		props: true,
	},
]

export default createRouter({
	history: createWebHashHistory(),
	routes,
})
