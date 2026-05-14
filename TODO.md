# TODO

## Corriger l’absence de `expert_photos` dans la table `rapports_expertise`
- [x] Vérifier le schéma actuel (colonne `expert_photos` manquante)
- [x] Créer/ajuster la migration pour ajouter `expert_photos` (JSON nullable) sur `rapports_expertise`
- [x] S’assurer que la migration protège contre les doublons (`Schema::hasColumn`)
- [x] Lancer `php artisan migrate`

- [ ] Vérifier que `RapportExpertise` stocke correctement `expert_photos` (casts/fillable)
- [ ] Tester l’endpoint `storeOrUpdateRapport` avec upload de `expert_photos`
- [ ] Tester la génération PDF (conversion base64 des photos expert)

