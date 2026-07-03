import { createRouter, createWebHashHistory } from 'vue-router'

import RecipeListView from './views/RecipeListView.vue'
import RecipeEditView from './views/RecipeEditView.vue'
import RecipeDetailView from './views/RecipeDetailView.vue'
import CookingView from './views/CookingView.vue'

// NOTE: route components are imported statically (eager) on purpose. With lazy
// `() => import()` components, the first (cold) navigation to a route resolved
// the route but <router-view> failed to swap in the async component, leaving the
// previous view mounted (e.g. clicking "New recipe" kept showing the list).
// Static imports resolve synchronously and avoid that race.
const routes = [
	{
		path: '/',
		name: 'list',
		component: RecipeListView,
	},
	{
		path: '/new',
		name: 'new',
		component: RecipeEditView,
	},
	{
		path: '/:uuid',
		name: 'detail',
		component: RecipeDetailView,
		props: true,
	},
	{
		path: '/:uuid/edit',
		name: 'edit',
		component: RecipeEditView,
		props: true,
	},
	{
		path: '/:uuid/cook',
		name: 'cook',
		component: CookingView,
		props: true,
	},
]

export default createRouter({
	history: createWebHashHistory(),
	routes,
})
