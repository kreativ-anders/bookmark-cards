// Cancellation (§ 312k BGB) and withdrawal (§ 356a BGB) without login: masked mailto buttons on /cancel
describe('Contract requests', () => {
  beforeEach(() => {
    cy.blockAnalytics();
  });

  it('reaches "Cancel now" from the footer', () => {
    cy.visit('/');
    cy.contains('footer a', 'Cancel contracts here').click();

    cy.contains('#cancel-contract a[role="button"]', 'Cancel now').as('button')
      .should('have.attr', 'href', '#cancel-contract'); // masked until used
    cy.get('@button').trigger('pointerdown')
      .should('have.attr', 'href')
      .and('match', /^mailto:bookmark\.cards\.cancel@kreativ-anders\.de\?subject=Cancel%20my%20Bookmark\.cards%20subscription&body=/);
    cy.get('main footer').should('contain', 'need an email app')
      .and('contain', 'bookmark.cards.cancel@kreativ-anders.de'); // revealed by JavaScript
  });

  it('reaches "Confirm withdrawal" from the footer', () => {
    cy.visit('/');
    cy.contains('footer a', 'Withdraw from contract').click();

    cy.location('hash').should('eq', '#withdraw');
    cy.contains('#withdraw a[role="button"]', 'Confirm withdrawal')
      .focus()
      .should('have.attr', 'href')
      .and('match', /^mailto:bookmark\.cards\.cancel@kreativ-anders\.de\?subject=Withdraw%20from%20my%20Bookmark\.cards%20contract&body=/);
  });
});
