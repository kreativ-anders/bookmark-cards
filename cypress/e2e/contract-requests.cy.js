// Cancellation (§ 312k BGB) and withdrawal (§ 356a BGB) without login: mailto buttons, site/plugins/contract-requests
describe('Contract requests', () => {
  beforeEach(() => {
    cy.blockAnalytics();
  });

  it('reaches "Cancel now" from the footer', () => {
    cy.visit('/');
    cy.contains('footer a', 'Cancel contracts here').click();

    cy.contains('#cancel-form a[role="button"]', 'Cancel now').as('button')
      .should('have.attr', 'href', '#cancel-form'); // masked until used
    cy.get('@button').trigger('pointerdown')
      .should('have.attr', 'href')
      .and('match', /^mailto:bookmark\.cards\.cancel@kreativ-anders\.de\?subject=Cancellation%20of%20my%20Bookmark\.cards%20subscription&body=/);
    cy.get('#cancel-form').should('contain', 'needs a mail program')
      .and('contain', 'bookmark.cards.cancel@kreativ-anders.de'); // revealed by JavaScript
  });

  it('reaches "Confirm withdrawal" from the footer', () => {
    cy.visit('/');
    cy.contains('footer a', 'Withdraw from contract').click();

    cy.contains('#withdraw-form a[role="button"]', 'Confirm withdrawal')
      .focus()
      .should('have.attr', 'href')
      .and('match', /^mailto:[^?]+\?subject=Withdrawal%20from%20my%20Bookmark\.cards%20contract&body=/);
  });
});
